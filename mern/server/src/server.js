import "dotenv/config";
import express from "express";
import cors from "cors";
import morgan from "morgan";
import mongoose from "mongoose";
import bcrypt from "bcryptjs";
import jwt from "jsonwebtoken";
import multer from "multer";
import { randomBytes } from "node:crypto";
import { mkdirSync, readFileSync, unlinkSync } from "node:fs";
import { extname, join } from "node:path";
import { fileURLToPath } from "node:url";
import {
  User,
  Category,
  Product,
  Order,
  InventoryLog,
  AuditLog,
  Verification,
  Notification,
} from "./models.js";

const app = express();
app.use(
  cors({
    origin: process.env.CLIENT_URL || "http://localhost:5173",
    credentials: true,
  }),
);
app.use(express.json({ limit: "2mb" }));
app.use(morgan("dev"));

const uploadsDirectory = fileURLToPath(new URL("../uploads/", import.meta.url));
const uploadDirectories = {
  products: join(uploadsDirectory, "products"),
  categories: join(uploadsDirectory, "categories"),
};
Object.values(uploadDirectories).forEach((directory) =>
  mkdirSync(directory, { recursive: true }),
);
app.use(
  "/uploads",
  express.static(uploadsDirectory, {
    fallthrough: false,
    index: false,
    maxAge: "7d",
  }),
);

const sign = (user) =>
  jwt.sign(
    { sub: user._id.toString(), role: user.role },
    process.env.JWT_SECRET || "development-secret",
    { expiresIn: "8h" },
  );
const passwordError = (password) => {
  if (
    typeof password !== "string" ||
    password.length < 12 ||
    !/[A-Z]/.test(password) ||
    !/[a-z]/.test(password) ||
    !/[0-9]/.test(password) ||
    !/[^A-Za-z0-9]/.test(password)
  ) {
    return "Password must contain 12+ characters, upper/lowercase, a number and a symbol.";
  }
  return "";
};
const auth = async (req, res, next) => {
  try {
    const token = req.headers.authorization?.replace(/^Bearer\s+/i, "");
    if (!token)
      return res.status(401).json({ message: "Authentication required." });
    const payload = jwt.verify(
      token,
      process.env.JWT_SECRET || "development-secret",
    );
    req.user = await User.findById(payload.sub);
    if (!req.user || req.user.status !== "active")
      return res.status(401).json({ message: "Account is not active." });
    next();
  } catch {
    res.status(401).json({ message: "Invalid or expired session." });
  }
};
const roles =
  (...allowed) =>
  (req, res, next) =>
    allowed.includes(req.user.role)
      ? next()
      : res.status(403).json({ message: "Access denied." });
const audit = (req, activity, description) =>
  AuditLog.create({
    user: req.user?._id,
    activity,
    description,
    ipAddress: req.ip,
  });
const orderNumber = () =>
  `NRF-${Date.now().toString(36).toUpperCase()}-${Math.random().toString(36).slice(2, 8).toUpperCase()}`;
const imageTypes = {
  "image/jpeg": "jpg",
  "image/png": "png",
  "image/webp": "webp",
};
const createImageUpload = (directory) =>
  multer({
    storage: multer.diskStorage({
      destination: uploadDirectories[directory],
      filename: (_req, file, callback) =>
        callback(
          null,
          `${randomBytes(16).toString("hex")}.${imageTypes[file.mimetype]}`,
        ),
    }),
    limits: {
      fileSize: 2 * 1024 * 1024,
      files: 1,
      fields: 12,
      fieldSize: 64 * 1024,
    },
    fileFilter: (_req, file, callback) => {
      const extension = extname(file.originalname).toLowerCase();
      const validExtension =
        file.mimetype === "image/jpeg"
          ? [".jpg", ".jpeg"].includes(extension)
          : `.${imageTypes[file.mimetype]}` === extension;
      if (!imageTypes[file.mimetype] || !validExtension)
        return callback(
          Object.assign(
            new Error("Only JPG, PNG or WEBP images up to 2 MB are allowed."),
            { status: 415 },
          ),
        );
      callback(null, true);
    },
  }).single("image");
const productImageUpload = createImageUpload("products");
const categoryImageUpload = createImageUpload("categories");
const validImageSignature = (file) => {
  const bytes = readFileSync(file.path);
  if (file.mimetype === "image/jpeg")
    return bytes[0] === 0xff && bytes[1] === 0xd8 && bytes[2] === 0xff;
  if (file.mimetype === "image/png")
    return bytes
      .subarray(0, 8)
      .equals(Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]));
  return (
    file.mimetype === "image/webp" &&
    bytes.toString("ascii", 0, 4) === "RIFF" &&
    bytes.toString("ascii", 8, 12) === "WEBP"
  );
};
const verifyImage = (directory) => (req, _res, next) => {
  if (!req.file) return next();
  if (!validImageSignature(req.file)) {
    try {
      unlinkSync(req.file.path);
    } catch (error) {
      if (error.code !== "ENOENT") return next(error);
    }
    return next(
      Object.assign(
        new Error("The uploaded file is not a valid JPG, PNG or WEBP image."),
        { status: 415 },
      ),
    );
  }
  req.file.publicPath = `/uploads/${directory}/${req.file.filename}`;
  next();
};
const verifyProductImage = verifyImage("products");
const verifyCategoryImage = verifyImage("categories");
const removeUploadedImage = (file) => {
  if (!file?.path) return;
  try {
    unlinkSync(file.path);
  } catch (error) {
    if (error.code !== "ENOENT") throw error;
  }
};
const removeManagedImage = (image, directory) => {
  const match =
    /^\/uploads\/(products|categories)\/([a-f0-9]{32}\.(?:jpg|png|webp))$/.exec(
      image || "",
    );
  if (!match || match[1] !== directory) return;
  try {
    unlinkSync(join(uploadDirectories[directory], match[2]));
  } catch (error) {
    if (error.code !== "ENOENT") throw error;
  }
};
const removeUploadedProductImage = removeUploadedImage;
const removeUploadedCategoryImage = removeUploadedImage;
const removeManagedProductImage = (image) =>
  removeManagedImage(image, "products");
const removeManagedCategoryImage = (image) =>
  removeManagedImage(image, "categories");
const productFields = (body, includeQuantity = false) => {
  const allowed = [
    "category",
    "name",
    "brand",
    "model",
    "description",
    "price",
    "lowStockThreshold",
    "availability",
  ];
  if (includeQuantity) allowed.push("quantity");
  return Object.fromEntries(
    allowed
      .filter((field) => Object.prototype.hasOwnProperty.call(body, field))
      .map((field) => [field, body[field]]),
  );
};
const categoryFields = (body) =>
  Object.fromEntries(
    ["name", "description"]
      .filter((field) => Object.prototype.hasOwnProperty.call(body, field))
      .map((field) => [field, body[field]]),
  );

app.get("/api/health", (_req, res) => res.json({ status: "ok" }));

app.post("/api/auth/register", async (req, res, next) => {
  try {
    const { fullName, email, password, phone, address } = req.body;
    if (!fullName?.trim() || !email?.trim() || !password)
      return res
        .status(400)
        .json({ message: "Name, email and password are required." });
    const invalidPassword = passwordError(password);
    if (invalidPassword)
      return res.status(400).json({ message: invalidPassword });
    if (await User.exists({ email: email.toLowerCase().trim() }))
      return res
        .status(409)
        .json({ message: "That email is already registered." });
    const user = await User.create({
      role: "customer",
      fullName: fullName.trim(),
      email: email.toLowerCase().trim(),
      passwordHash: await bcrypt.hash(password, 12),
      phone,
      address,
    });
    res.status(201).json({ message: "Account created. You can now log in." });
  } catch (error) {
    next(error);
  }
});

app.post("/api/auth/login", async (req, res, next) => {
  try {
    const user = await User.findOne({
      email: String(req.body.email || "")
        .toLowerCase()
        .trim(),
    }).select("+passwordHash");
    const ok =
      user &&
      (await bcrypt.compare(
        String(req.body.password || ""),
        user.passwordHash,
      ));
    if (!ok || user.status !== "active")
      return res.status(401).json({ message: "Invalid email or password." });
    user.lastLogin = new Date();
    await user.save();
    await AuditLog.create({
      user: user._id,
      activity: "Login",
      description: `${user.role[0].toUpperCase() + user.role.slice(1)} logged in.`,
      ipAddress: req.ip,
    });
    res.json({
      token: sign(user),
      user: {
        id: user._id,
        role: user.role,
        name: user.fullName,
        email: user.email,
      },
    });
  } catch (error) {
    next(error);
  }
});

app.get("/api/auth/me", auth, (req, res) =>
  res.json({
    id: req.user._id,
    role: req.user.role,
    name: req.user.fullName,
    email: req.user.email,
    phone: req.user.phone,
    address: req.user.address,
  }),
);
app.post("/api/auth/logout", auth, async (req, res) => {
  await audit(req, "Logout", "User logged out.");
  res.json({ message: "Logout successful." });
});
app.patch("/api/auth/profile", auth, async (req, res, next) => {
  try {
    const updates = {};
    for (const field of ["fullName", "email", "phone", "address"]) {
      if (Object.prototype.hasOwnProperty.call(req.body, field))
        updates[field] = req.body[field];
    }
    if (updates.fullName !== undefined)
      updates.fullName = String(updates.fullName).trim();
    if (updates.email !== undefined)
      updates.email = String(updates.email).trim().toLowerCase();
    if (updates.phone !== undefined)
      updates.phone = String(updates.phone).trim();
    if (updates.address !== undefined)
      updates.address = String(updates.address).trim();
    const fullName = updates.fullName ?? req.user.fullName;
    const email = updates.email ?? req.user.email;
    if (!fullName)
      return res.status(400).json({ message: "Full name is required." });
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
      return res
        .status(400)
        .json({ message: "A valid email address is required." });
    if (await User.exists({ email, _id: { $ne: req.user._id } }))
      return res.status(409).json({ message: "That email is already in use." });
    const user = await User.findByIdAndUpdate(
      req.user._id,
      { $set: updates },
      { new: true, runValidators: true },
    );
    await audit(req, "Profile Updated", "User profile updated.");
    res.json({
      id: user._id,
      role: user.role,
      name: user.fullName,
      email: user.email,
      phone: user.phone,
      address: user.address,
    });
  } catch (e) {
    next(e);
  }
});
app.patch("/api/auth/password", auth, async (req, res, next) => {
  try {
    const { currentPassword, newPassword } = req.body;
    if (!currentPassword || !newPassword)
      return res
        .status(400)
        .json({ message: "Current and new passwords are required." });
    const invalidPassword = passwordError(newPassword);
    if (invalidPassword)
      return res.status(400).json({ message: invalidPassword });
    const user = await User.findById(req.user._id).select("+passwordHash");
    if (!(await bcrypt.compare(String(currentPassword), user.passwordHash)))
      return res
        .status(400)
        .json({ message: "Current password is incorrect." });
    if (await bcrypt.compare(newPassword, user.passwordHash))
      return res
        .status(400)
        .json({
          message: "Choose a password different from your current password.",
        });
    user.passwordHash = await bcrypt.hash(newPassword, 12);
    await user.save();
    await audit(req, "Password Changed", "User changed their password.");
    res.json({ message: "Password changed successfully." });
  } catch (e) {
    next(e);
  }
});

app.get("/api/categories", auth, async (_req, res, next) => {
  try {
    res.json(await Category.find().sort({ name: 1 }));
  } catch (e) {
    next(e);
  }
});
app.post(
  "/api/categories",
  auth,
  roles("admin"),
  categoryImageUpload,
  verifyCategoryImage,
  async (req, res, next) => {
    let created = false;
    try {
      const fields = categoryFields(req.body);
      if (req.file) fields.image = req.file.publicPath;
      const category = await Category.create(fields);
      created = true;
      await audit(
        req,
        "Category Created",
        `Category "${category.name}" created.`,
      );
      res.status(201).json(category);
    } catch (error) {
      if (!created && req.file) {
        try {
          removeUploadedCategoryImage(req.file);
        } catch (cleanupError) {
          console.error(
            "Could not remove failed category image upload.",
            cleanupError,
          );
        }
      }
      next(error);
    }
  },
);
app.put(
  "/api/categories/:id",
  auth,
  roles("admin"),
  categoryImageUpload,
  verifyCategoryImage,
  async (req, res, next) => {
    let saved = false;
    try {
      const category = await Category.findById(req.params.id);
      if (!category) {
        removeUploadedCategoryImage(req.file);
        return res.status(404).json({ message: "Category not found." });
      }
      const previousImage = category.image;
      Object.assign(category, categoryFields(req.body));
      if (req.file) category.image = req.file.publicPath;
      else if (req.body.removeImage === "true") category.image = null;
      await category.save();
      saved = true;
      if (
        previousImage &&
        previousImage !== category.image &&
        (req.file || req.body.removeImage === "true")
      ) {
        try {
          removeManagedCategoryImage(previousImage);
        } catch (cleanupError) {
          console.error(
            "Could not remove replaced category image.",
            cleanupError,
          );
        }
      }
      await audit(
        req,
        "Category Updated",
        `Category "${category.name}" updated.`,
      );
      res.json(category);
    } catch (error) {
      if (!saved && req.file) {
        try {
          removeUploadedCategoryImage(req.file);
        } catch (cleanupError) {
          console.error(
            "Could not remove failed category image upload.",
            cleanupError,
          );
        }
      }
      next(error);
    }
  },
);
app.delete(
  "/api/categories/:id",
  auth,
  roles("admin"),
  async (req, res, next) => {
    try {
      const category = await Category.findById(req.params.id);
      if (!category)
        return res.status(404).json({ message: "Category not found." });
      if (await Product.exists({ category: req.params.id, isDeleted: false }))
        return res
          .status(409)
          .json({
            message: "Category cannot be deleted because products use it.",
          });
      await Category.findByIdAndDelete(req.params.id);
      try {
        removeManagedCategoryImage(category.image);
      } catch (cleanupError) {
        console.error("Could not remove deleted category image.", cleanupError);
      }
      await audit(
        req,
        "Category Deleted",
        `Category "${category.name}" deleted.`,
      );
      res.json({ message: "Category deleted." });
    } catch (e) {
      next(e);
    }
  },
);

app.get("/api/products", auth, async (req, res, next) => {
  try {
    const filter = req.user.role === "customer" ? { isDeleted: false } : {};
    if (req.query.q)
      filter.$or = [
        { name: new RegExp(req.query.q, "i") },
        { brand: new RegExp(req.query.q, "i") },
        { model: new RegExp(req.query.q, "i") },
      ];
    if (req.query.category) filter.category = req.query.category;
    if (req.query.availability) filter.availability = req.query.availability;
    if (req.query.archived === "1") filter.isDeleted = true;
    const page = Math.max(1, Number(req.query.page) || 1);
    const limit = Math.min(100, Math.max(1, Number(req.query.limit) || 20));
    const [items, total] = await Promise.all([
      Product.find(filter)
        .populate("category")
        .sort({ createdAt: -1 })
        .skip((page - 1) * limit)
        .limit(limit),
      Product.countDocuments(filter),
    ]);
    res.json({ items, total, page, pages: Math.ceil(total / limit) });
  } catch (e) {
    next(e);
  }
});
app.get("/api/products/:id", auth, async (req, res, next) => {
  try {
    const product = await Product.findById(req.params.id).populate("category");
    if (!product)
      return res.status(404).json({ message: "Product not found." });
    res.json(product);
  } catch (e) {
    next(e);
  }
});
app.post(
  "/api/products",
  auth,
  roles("admin"),
  productImageUpload,
  verifyProductImage,
  async (req, res, next) => {
    let created = false;
    try {
      const fields = productFields(req.body, true);
      if (req.file) fields.image = req.file.publicPath;
      const product = await Product.create(fields);
      created = true;
      await audit(req, "Product Created", `Product "${product.name}" created.`);
      res.status(201).json(product);
    } catch (error) {
      if (!created && req.file) {
        try {
          removeUploadedProductImage(req.file);
        } catch (cleanupError) {
          console.error(
            "Could not remove failed product image upload.",
            cleanupError,
          );
        }
      }
      next(error);
    }
  },
);
app.put(
  "/api/products/:id",
  auth,
  roles("admin"),
  productImageUpload,
  verifyProductImage,
  async (req, res, next) => {
    let saved = false;
    try {
      const product = await Product.findById(req.params.id);
      if (!product) {
        removeUploadedProductImage(req.file);
        return res.status(404).json({ message: "Product not found." });
      }
      const previousImage = product.image;
      Object.assign(product, productFields(req.body));
      if (req.file) product.image = req.file.publicPath;
      else if (req.body.removeImage === "true") product.image = null;
      await product.save();
      saved = true;
      if (
        previousImage &&
        previousImage !== product.image &&
        (req.file || req.body.removeImage === "true")
      ) {
        try {
          removeManagedProductImage(previousImage);
        } catch (cleanupError) {
          console.error(
            "Could not remove replaced product image.",
            cleanupError,
          );
        }
      }
      await audit(req, "Product Updated", `Product "${product.name}" updated.`);
      res.json(await product.populate("category"));
    } catch (error) {
      if (!saved && req.file) {
        try {
          removeUploadedProductImage(req.file);
        } catch (cleanupError) {
          console.error(
            "Could not remove failed product image upload.",
            cleanupError,
          );
        }
      }
      next(error);
    }
  },
);
app.delete(
  "/api/products/:id",
  auth,
  roles("admin"),
  async (req, res, next) => {
    try {
      if (
        await Order.exists({
          "items.product": req.params.id,
          status: { $in: ["pending", "under_review"] },
        })
      )
        return res
          .status(409)
          .json({ message: "Cannot archive a product in an open request." });
      const product = await Product.findByIdAndUpdate(
        req.params.id,
        {
          isDeleted: true,
          deletedAt: new Date(),
          availability: "discontinued",
        },
        { new: true },
      );
      if (!product)
        return res.status(404).json({ message: "Product not found." });
      await audit(
        req,
        "Product Deleted",
        `Product "${product.name}" archived.`,
      );
      res.json(product);
    } catch (e) {
      next(e);
    }
  },
);
app.post(
  "/api/products/:id/restore",
  auth,
  roles("admin"),
  async (req, res, next) => {
    try {
      const product = await Product.findByIdAndUpdate(
        req.params.id,
        { isDeleted: false, deletedAt: null, availability: "unavailable" },
        { new: true },
      );
      res.json(product);
    } catch (e) {
      next(e);
    }
  },
);

app.post(
  "/api/products/:id/adjust",
  auth,
  roles("admin", "staff"),
  async (req, res, next) => {
    try {
      const quantity = Number(req.body.quantity);
      const reason = String(req.body.reason || "").trim();
      if (!Number.isInteger(quantity) || quantity < 0)
        return res
          .status(422)
          .json({ message: "Quantity must be a whole number." });
      if (reason.length < 3)
        return res.status(422).json({ message: "A reason is required." });
      const product = await Product.findById(req.params.id);
      if (!product)
        return res.status(404).json({ message: "Product not found." });
      if (product.quantity === quantity)
        return res
          .status(409)
          .json({ message: "The new quantity equals the current quantity." });
      const previous = product.quantity;
      product.quantity = quantity;
      await product.save();
      await InventoryLog.create({
        product: product._id,
        previousQuantity: previous,
        newQuantity: quantity,
        user: req.user._id,
        reason,
      });
      await audit(
        req,
        "Inventory Adjusted",
        `"${product.name}" changed from ${previous} to ${quantity}. Reason: ${reason}`,
      );
      res.json(product);
    } catch (e) {
      next(e);
    }
  },
);
app.get(
  "/api/inventory/history",
  auth,
  roles("admin", "staff"),
  async (req, res, next) => {
    try {
      const filter = req.query.product ? { product: req.query.product } : {};
      res.json(
        await InventoryLog.find(filter)
          .populate("product", "name")
          .populate("user", "fullName")
          .sort({ createdAt: -1 })
          .limit(200),
      );
    } catch (e) {
      next(e);
    }
  },
);

app.get("/api/orders", auth, async (req, res, next) => {
  try {
    const filter =
      req.user.role === "customer" ? { customer: req.user._id } : {};
    if (req.query.status) filter.status = req.query.status;
    const orders = await Order.find(filter)
      .populate("customer", "fullName email")
      .populate("reviewedBy", "fullName")
      .sort({ createdAt: -1 });
    res.json(orders);
  } catch (e) {
    next(e);
  }
});
app.post("/api/orders", auth, roles("customer"), async (req, res, next) => {
  try {
    const ids = (req.body.items || []).filter(
      (item) => item.product && item.quantity > 0,
    );
    if (!ids.length)
      return res.status(400).json({ message: "Select at least one product." });
    const items = await Promise.all(
      ids.map(async (item) => {
        const product = await Product.findOne({
          _id: item.product,
          isDeleted: false,
          availability: "available",
        });
        if (!product)
          throw Object.assign(
            new Error("One of the selected products is unavailable."),
            { status: 400 },
          );
        if (item.quantity > product.quantity)
          throw Object.assign(
            new Error(`${product.name} does not have enough stock.`),
            { status: 400 },
          );
        return {
          product: product._id,
          name: product.name,
          quantity: item.quantity,
          unitPrice: product.price,
        };
      }),
    );
    const order = await Order.create({
      orderNumber: orderNumber(),
      customer: req.user._id,
      items,
      customerNotes: req.body.customerNotes,
    });
    await audit(
      req,
      "Order Submitted",
      `Order ${order.orderNumber} submitted.`,
    );
    res.status(201).json(order);
  } catch (e) {
    next(e);
  }
});
app.get("/api/orders/:id", auth, async (req, res, next) => {
  try {
    const order = await Order.findById(req.params.id).populate(
      "customer",
      "fullName email",
    );
    if (!order) return res.status(404).json({ message: "Order not found." });
    if (
      req.user.role === "customer" &&
      order.customer._id.toString() !== req.user._id.toString()
    )
      return res.status(403).json({ message: "Access denied." });
    res.json(order);
  } catch (e) {
    next(e);
  }
});
app.patch(
  "/api/orders/:id/status",
  auth,
  roles("admin", "staff"),
  async (req, res, next) => {
    try {
      const allowed = [
        "pending",
        "under_review",
        "approved_for_simulation",
        "rejected",
        "cancelled",
      ];
      if (!allowed.includes(req.body.status))
        return res.status(400).json({ message: "Invalid order status." });
      if (req.body.status === "rejected" && !req.body.rejectionReason?.trim())
        return res
          .status(400)
          .json({ message: "A rejection reason is required." });
      const order = await Order.findById(req.params.id);
      if (!order) return res.status(404).json({ message: "Order not found." });
      const previous = order.status;
      Object.assign(order, {
        status: req.body.status,
        adminNotes: req.body.adminNotes,
        rejectionReason: req.body.rejectionReason,
        reviewedBy: req.user._id,
      });
      await order.save();
      await audit(
        req,
        "Order Status Changed",
        `Order ${order.orderNumber}: ${previous} to ${order.status}.`,
      );
      res.json(order);
    } catch (e) {
      next(e);
    }
  },
);

app.get(
  "/api/verifications",
  auth,
  roles("admin", "staff"),
  async (_req, res, next) => {
    try {
      res.json(
        await Verification.find()
          .populate("user", "fullName email")
          .populate("reviewer", "fullName")
          .sort({ createdAt: -1 }),
      );
    } catch (e) {
      next(e);
    }
  },
);
app.get("/api/verifications/me", auth, async (req, res, next) => {
  try {
    res.json(
      await Verification.find({ user: req.user._id }).sort({ createdAt: -1 }),
    );
  } catch (e) {
    next(e);
  }
});
app.get(
  "/api/verifications/:id",
  auth,
  roles("admin", "staff"),
  async (req, res, next) => {
    try {
      const record = await Verification.findById(req.params.id)
        .populate("user", "fullName email")
        .populate("reviewer", "fullName");
      if (!record)
        return res.status(404).json({ message: "Verification not found." });
      res.json(record);
    } catch (e) {
      next(e);
    }
  },
);
app.post(
  "/api/verifications",
  auth,
  roles("customer"),
  async (req, res, next) => {
    try {
      if (
        await Verification.exists({
          user: req.user._id,
          status: "pending_review",
        })
      )
        return res
          .status(409)
          .json({
            message: "You already have a verification request awaiting review.",
          });
      const record = await Verification.create({
        user: req.user._id,
        customerNote: String(req.body.customerNote || "").trim(),
        status: "pending_review",
      });
      await audit(
        req,
        "Verification Submitted",
        "Customer submitted a mock age declaration.",
      );
      res.status(201).json(record);
    } catch (e) {
      next(e);
    }
  },
);
app.patch(
  "/api/verifications/:id",
  auth,
  roles("admin", "staff"),
  async (req, res, next) => {
    try {
      if (!["pending_review", "verified", "rejected"].includes(req.body.status))
        return res
          .status(400)
          .json({ message: "Invalid verification status." });
      const record = await Verification.findByIdAndUpdate(
        req.params.id,
        {
          status: req.body.status,
          reviewer: req.user._id,
          reviewedAt: new Date(),
          remarks: String(req.body.remarks || "").trim(),
        },
        { new: true, runValidators: true },
      );
      if (!record)
        return res.status(404).json({ message: "Verification not found." });
      await audit(
        req,
        "Verification Reviewed",
        `Verification ${record._id} marked ${record.status}.`,
      );
      res.json(record);
    } catch (e) {
      next(e);
    }
  },
);

app.get("/api/users", auth, roles("admin"), async (_req, res, next) => {
  try {
    res.json(await User.find().sort({ createdAt: -1 }));
  } catch (e) {
    next(e);
  }
});
app.get("/api/users/:id", auth, roles("admin"), async (req, res, next) => {
  try {
    const user = await User.findById(req.params.id);
    if (!user) return res.status(404).json({ message: "User not found." });
    res.json(user);
  } catch (e) {
    next(e);
  }
});
app.post("/api/users", auth, roles("admin"), async (req, res, next) => {
  try {
    const invalidPassword = passwordError(req.body.password);
    if (invalidPassword)
      return res.status(400).json({ message: invalidPassword });
    const user = await User.create({
      fullName: req.body.fullName,
      email: req.body.email,
      role: req.body.role,
      status: req.body.status,
      phone: req.body.phone,
      address: req.body.address,
      passwordHash: await bcrypt.hash(req.body.password, 12),
    });
    await audit(req, "Account Created", `Account "${user.fullName}" created.`);
    res.status(201).json(user);
  } catch (e) {
    next(e);
  }
});
app.patch("/api/users/:id", auth, roles("admin"), async (req, res, next) => {
  try {
    const updates = {};
    for (const field of [
      "fullName",
      "email",
      "role",
      "status",
      "phone",
      "address",
    ]) {
      if (Object.prototype.hasOwnProperty.call(req.body, field))
        updates[field] = req.body[field];
    }
    if (req.body.password) {
      const invalidPassword = passwordError(req.body.password);
      if (invalidPassword)
        return res.status(400).json({ message: invalidPassword });
      updates.passwordHash = await bcrypt.hash(req.body.password, 12);
    }
    const user = await User.findByIdAndUpdate(
      req.params.id,
      { $set: updates },
      { new: true, runValidators: true },
    );
    if (!user) return res.status(404).json({ message: "User not found." });
    await audit(req, "Account Updated", `Account "${user.fullName}" updated.`);
    res.json(user);
  } catch (e) {
    next(e);
  }
});

app.get("/api/audit", auth, roles("admin"), async (_req, res, next) => {
  try {
    res.json(
      await AuditLog.find()
        .populate("user", "fullName email")
        .sort({ createdAt: -1 })
        .limit(500),
    );
  } catch (e) {
    next(e);
  }
});
app.get("/api/notifications", auth, async (req, res, next) => {
  try {
    res.json(
      await Notification.find({ user: req.user._id })
        .sort({ createdAt: -1 })
        .limit(100),
    );
  } catch (e) {
    next(e);
  }
});
app.patch("/api/notifications/:id/read", auth, async (req, res, next) => {
  try {
    const notification = await Notification.findOneAndUpdate(
      { _id: req.params.id, user: req.user._id },
      { isRead: true },
      { new: true },
    );
    res.json(notification);
  } catch (e) {
    next(e);
  }
});

app.get("/api/dashboard", auth, async (req, res, next) => {
  try {
    const filter =
      req.user.role === "customer" ? { customer: req.user._id } : {};
    const [products, categories, orders, lowStock, notifications, audit] =
      await Promise.all([
        Product.countDocuments({ isDeleted: false }),
        Category.countDocuments(),
        Order.countDocuments(filter),
        Product.countDocuments({
          isDeleted: false,
          $expr: { $lte: ["$quantity", "$lowStockThreshold"] },
        }),
        Notification.countDocuments({ user: req.user._id, isRead: false }),
        req.user.role === "admin"
          ? AuditLog.find()
              .populate("user", "fullName")
              .sort({ createdAt: -1 })
              .limit(8)
          : [],
      ]);
    const byStatus = await Order.aggregate([
      { $match: filter },
      { $group: { _id: "$status", count: { $sum: 1 } } },
    ]);
    res.json({
      products,
      categories,
      orders,
      lowStock,
      notifications,
      byStatus,
      audit,
    });
  } catch (e) {
    next(e);
  }
});

app.use((error, _req, res, _next) => {
  const uploadStatus =
    error instanceof multer.MulterError
      ? error.code === "LIMIT_FILE_SIZE"
        ? 413
        : 400
      : null;
  const status =
    uploadStatus || error.status || (error.code === 11000 ? 409 : 500);
  const message =
    error instanceof multer.MulterError
      ? error.code === "LIMIT_FILE_SIZE"
        ? "Image must be 2 MB or smaller."
        : "Upload one valid image."
      : status === 500
        ? "An unexpected server error occurred."
        : error.message;
  res.status(status).json({ message });
});

const port = process.env.PORT || 5000;
await mongoose.connect(
  process.env.MONGODB_URI || "mongodb://127.0.0.1:27017/nerfops",
);
app.listen(port, () =>
  console.log(`NerfOps API listening on http://localhost:${port}`),
);
