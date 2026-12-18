import mongoose from "mongoose";

const baseOptions = { timestamps: true };

export const User = mongoose.model(
  "User",
  new mongoose.Schema(
    {
      role: {
        type: String,
        enum: ["admin", "staff", "customer"],
        default: "customer",
      },
      fullName: { type: String, required: true, trim: true },
      email: {
        type: String,
        required: true,
        unique: true,
        lowercase: true,
        trim: true,
      },
      passwordHash: { type: String, required: true, select: false },
      status: {
        type: String,
        enum: ["active", "inactive", "suspended"],
        default: "active",
      },
      phone: String,
      address: String,
      lastLogin: Date,
    },
    {
      ...baseOptions,
      toJSON: {
        transform(_document, returned) {
          delete returned.passwordHash;
          delete returned.__v;
          return returned;
        },
      },
    },
  ),
);

export const Category = mongoose.model(
  "Category",
  new mongoose.Schema(
    {
      name: { type: String, required: true, unique: true, trim: true },
      description: String,
      image: String,
    },
    baseOptions,
  ),
);

export const Product = mongoose.model(
  "Product",
  new mongoose.Schema(
    {
      category: {
        type: mongoose.Schema.Types.ObjectId,
        ref: "Category",
        required: true,
      },
      name: { type: String, required: true, trim: true },
      brand: { type: String, required: true, default: "Nerf" },
      model: String,
      description: String,
      image: String,
      price: { type: Number, required: true, min: 0, default: 0 },
      quantity: { type: Number, required: true, min: 0, default: 0 },
      lowStockThreshold: { type: Number, required: true, min: 0, default: 5 },
      availability: {
        type: String,
        enum: ["available", "unavailable", "discontinued"],
        default: "available",
      },
      isDeleted: { type: Boolean, default: false },
      deletedAt: Date,
    },
    baseOptions,
  ),
);

export const Order = mongoose.model(
  "Order",
  new mongoose.Schema(
    {
      orderNumber: { type: String, required: true, unique: true },
      customer: {
        type: mongoose.Schema.Types.ObjectId,
        ref: "User",
        required: true,
      },
      items: [
        {
          product: {
            type: mongoose.Schema.Types.ObjectId,
            ref: "Product",
            required: true,
          },
          name: String,
          quantity: { type: Number, required: true, min: 1 },
          unitPrice: { type: Number, required: true, min: 0 },
        },
      ],
      status: {
        type: String,
        enum: [
          "pending",
          "under_review",
          "approved_for_simulation",
          "rejected",
          "cancelled",
        ],
        default: "pending",
      },
      customerNotes: String,
      adminNotes: String,
      rejectionReason: String,
      reviewedBy: { type: mongoose.Schema.Types.ObjectId, ref: "User" },
    },
    baseOptions,
  ),
);

export const InventoryLog = mongoose.model(
  "InventoryLog",
  new mongoose.Schema(
    {
      product: {
        type: mongoose.Schema.Types.ObjectId,
        ref: "Product",
        required: true,
      },
      previousQuantity: { type: Number, required: true },
      newQuantity: { type: Number, required: true },
      user: {
        type: mongoose.Schema.Types.ObjectId,
        ref: "User",
        required: true,
      },
      reason: { type: String, required: true },
    },
    baseOptions,
  ),
);

export const AuditLog = mongoose.model(
  "AuditLog",
  new mongoose.Schema(
    {
      user: { type: mongoose.Schema.Types.ObjectId, ref: "User" },
      activity: { type: String, required: true },
      description: { type: String, required: true },
      ipAddress: String,
    },
    baseOptions,
  ),
);

export const Verification = mongoose.model(
  "Verification",
  new mongoose.Schema(
    {
      user: {
        type: mongoose.Schema.Types.ObjectId,
        ref: "User",
        required: true,
      },
      verificationType: { type: String, default: "Mock Age Declaration" },
      status: {
        type: String,
        enum: ["not_submitted", "pending_review", "verified", "rejected"],
        default: "not_submitted",
      },
      customerNote: String,
      reviewer: { type: mongoose.Schema.Types.ObjectId, ref: "User" },
      reviewedAt: Date,
      remarks: String,
    },
    baseOptions,
  ),
);

export const Notification = mongoose.model(
  "Notification",
  new mongoose.Schema(
    {
      user: {
        type: mongoose.Schema.Types.ObjectId,
        ref: "User",
        required: true,
      },
      title: { type: String, required: true },
      message: { type: String, required: true },
      link: String,
      isRead: { type: Boolean, default: false },
    },
    baseOptions,
  ),
);
