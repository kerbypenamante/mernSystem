import React from "react";
import { useEffect, useRef, useState } from "react";
import {
  Link,
  Navigate,
  Route,
  Routes,
  useLocation,
  useNavigate,
  useParams,
} from "react-router-dom";
import { api } from "./api";

const money = (value) =>
  new Intl.NumberFormat("en-PH", { style: "currency", currency: "PHP" }).format(
    value || 0,
  );
const label = (value = "") =>
  value.replace(/_/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());

function BellIcon() {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.8"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
      <path d="M10 21h4" />
    </svg>
  );
}

function CustomerIcon() {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.7"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <circle cx="9" cy="8" r="3.5" />
      <path d="M2.5 20v-1.5A5.5 5.5 0 0 1 8 13h2a5.5 5.5 0 0 1 5.5 5.5V20zM16 4.8a3.5 3.5 0 0 1 0 6.4M17 13h.5a4 4 0 0 1 4 4v3h-4" />
    </svg>
  );
}

function UsersIcon() {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.7"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <circle cx="9" cy="8" r="3.5" />
      <path d="M2.5 20v-1.5A5.5 5.5 0 0 1 8 13h2a5.5 5.5 0 0 1 5.5 5.5V20zM16 5.5a3 3 0 0 1 0 5.5M17 14h.5a4 4 0 0 1 4 4v2h-4" />
    </svg>
  );
}

function ProfileIcon() {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.8"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <circle cx="12" cy="8" r="3.5" />
      <path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
    </svg>
  );
}

function LogoutIcon() {
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.8"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5" />
      <path d="M14 16l4-4-4-4M18 12H9" />
    </svg>
  );
}

function productImageUrl(image) {
  if (!image) return "/images/product-placeholder.svg";
  if (/^(?:https?:|blob:)/i.test(image)) return image;
  const apiOrigin = new URL(api.defaults.baseURL, window.location.origin)
    .origin;
  const normalized = image.replace(/\\/g, "/");
  if (/^[a-f0-9]{32}\.(?:jpg|png|webp)$/i.test(normalized))
    return `${apiOrigin}/uploads/products/${normalized}`;
  if (normalized.startsWith("/uploads/")) return `${apiOrigin}${normalized}`;
  return normalized.startsWith("/") ? normalized : `/${normalized}`;
}

function imageFileError(file) {
  if (!["image/jpeg", "image/png", "image/webp"].includes(file.type))
    return "Choose a JPG, PNG, or WEBP image.";
  if (file.size > 2 * 1024 * 1024) return "Image must be 2 MB or smaller.";
  return "";
}

function ProductImage({ image, name, className = "", altText }) {
  const [failed, setFailed] = useState(false);
  useEffect(() => setFailed(false), [image]);
  return (
    <img
      className={className}
      src={failed ? "/images/product-placeholder.svg" : productImageUrl(image)}
      alt={altText || (name ? `${name} product image` : "Product image")}
      loading="lazy"
      decoding="async"
      onError={() => {
        if (!failed) setFailed(true);
      }}
    />
  );
}

function App() {
  const [user, setUser] = useState(() =>
    JSON.parse(localStorage.getItem("nerfops_user") || "null"),
  );
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    if (!localStorage.getItem("nerfops_token")) return setLoading(false);
    api
      .get("/auth/me")
      .then(({ data }) => {
        setUser(data);
        localStorage.setItem("nerfops_user", JSON.stringify(data));
      })
      .catch(() => setUser(null))
      .finally(() => setLoading(false));
  }, []);
  if (loading) return <div className="loading">Loading NerfOps...</div>;
  return (
    <Routes>
      <Route
        path="/login"
        element={
          user ? (
            <Navigate to="/dashboard" replace />
          ) : (
            <Auth mode="login" onAuth={setUser} />
          )
        }
      />
      <Route
        path="/register"
        element={
          user ? (
            <Navigate to="/dashboard" replace />
          ) : (
            <Auth mode="register" onAuth={setUser} />
          )
        }
      />
      <Route
        path="/*"
        element={
          user ? (
            <Shell user={user} setUser={setUser} />
          ) : (
            <Navigate to="/login" replace />
          )
        }
      />
    </Routes>
  );
}

function Auth({ mode, onAuth }) {
  const [form, setForm] = useState({
    fullName: "",
    email: "",
    password: "",
    phone: "",
    address: "",
  });
  const [error, setError] = useState("");
  const navigate = useNavigate();
  const submit = async (event) => {
    event.preventDefault();
    setError("");
    try {
      if (mode === "register") {
        await api.post("/auth/register", form);
        navigate("/login");
      } else {
        const { data } = await api.post("/auth/login", {
          email: form.email,
          password: form.password,
        });
        localStorage.setItem("nerfops_token", data.token);
        localStorage.setItem("nerfops_user", JSON.stringify(data.user));
        onAuth(data.user);
        navigate("/dashboard");
      }
    } catch (err) {
      setError(err.response?.data?.message || "Request failed.");
    }
  };
  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value });
  return (
    <main className="auth-page">
      <form className="auth-card" onSubmit={submit}>
        <div className="brand-mark">
          NERF<span>OPS</span>
        </div>
        <h1>{mode === "login" ? "Welcome back" : "Create customer account"}</h1>
        {error && <div className="alert error">{error}</div>}
        {mode === "register" && (
          <label>
            Full name
            <input
              name="fullName"
              value={form.fullName}
              onChange={change}
              required
            />
          </label>
        )}
        <label>
          Email
          <input
            name="email"
            type="email"
            value={form.email}
            onChange={change}
            required
          />
        </label>
        {mode === "register" && (
          <>
            <label>
              Phone (optional)
              <input name="phone" value={form.phone} onChange={change} />
            </label>
            <label>
              Address (optional)
              <input name="address" value={form.address} onChange={change} />
            </label>
          </>
        )}
        <label>
          Password
          <input
            name="password"
            type="password"
            value={form.password}
            onChange={change}
            required
          />
        </label>
        <button className="primary" type="submit">
          {mode === "login" ? "Log in" : "Create account"}
        </button>
        <p>
          {mode === "login" ? (
            <>
              New customer? <Link to="/register">Create an account</Link>
            </>
          ) : (
            <>
              Already registered? <Link to="/login">Log in</Link>
            </>
          )}
        </p>
      </form>
    </main>
  );
}

function Shell({ user, setUser }) {
  const location = useLocation();
  const navigate = useNavigate();
  const admin = user.role === "admin";
  const staff = user.role === "staff";
  const logout = async () => {
    try {
      await api.post("/auth/logout");
    } catch (error) {
      console.error("Could not record logout.", error);
    }
    localStorage.removeItem("nerfops_token");
    localStorage.removeItem("nerfops_user");
    setUser(null);
    navigate("/login");
  };
  const focusProductSearch = () => {
    if (location.pathname !== "/dashboard") {
      navigate("/dashboard");
      window.setTimeout(
        () => document.getElementById("dashboard-product-search")?.focus(),
        100,
      );
      return;
    }
    document.getElementById("dashboard-product-search")?.focus();
  };
  const items = [
    ["Dashboard", "/dashboard", "▦"],
    ["Catalog", "/catalog", "◉"],
    ...(!admin && !staff
      ? [
          ["My Orders", "/orders", "▤"],
          ["My Verification", "/my-verification", "✓"],
        ]
      : []),
    ...(admin || staff
      ? [
          ["Orders", "/orders", "▤"],
          ["Inventory", "/inventory", "◆"],
          ["Verifications", "/verifications", "✓"],
        ]
      : []),
    ...(admin
      ? [
          ["Products", "/products", "□"],
          ["Categories", "/categories", "⌂"],
          ["Customers", "/customers", <CustomerIcon />],
          ["Users", "/users", <UsersIcon />],
          ["Audit Logs", "/audit", "≡"],
        ]
      : []),
  ];
  return (
    <div className="app-shell">
      <aside>
        <Link className="brand-mark" to="/dashboard">
          <span className="brand-icon">⬢</span>
          <span className="brand-name">Inventory</span>
        </Link>
        <nav>
          {items.map(([title, path, icon]) => (
            <Link
              key={path}
              title={title}
              aria-label={title}
              className={
                location.pathname === path ||
                location.pathname.startsWith(`${path}/`)
                  ? "active"
                  : ""
              }
              to={path}
            >
              <b>{icon}</b>
              <span>{title}</span>
            </Link>
          ))}
        </nav>
        <div className="sidebar-bottom">
          <Link
            to="/notifications"
            title="Notifications"
            aria-label="Notifications"
          >
            <b>
              <BellIcon />
            </b>
            <span>Notifications</span>
          </Link>
          <Link className="account-chip" to="/profile" title="Profile settings">
            <div className="avatar">{user.name?.slice(0, 1).toUpperCase()}</div>
            <span>
              {user.name}
              <small>{label(user.role)}</small>
            </span>
          </Link>
        </div>
      </aside>
      <main>
        <header className="topbar">
          <div className="location-select">
            <span>⌂</span>
            <div>
              <small>LOCATION</small>
              <strong>Stockroom · Main warehouse</strong>
            </div>
            <b>⌄</b>
          </div>
          <div className="topbar-tools">
            <div className="topbar-date" title="Current month">
              ▣ <span>This month</span>
            </div>
            <button
              onClick={focusProductSearch}
              aria-label="Search products"
              title="Search products"
            >
              ⌕
            </button>
            <Link
              to="/notifications"
              aria-label="Notifications"
              title="Notifications"
            >
              <BellIcon />
            </Link>
            <Link
              to="/profile"
              aria-label="Profile settings"
              title="Profile settings"
            >
              <ProfileIcon />
            </Link>
            <button onClick={logout} aria-label="Log out" title="Log out">
              <LogoutIcon />
            </button>
          </div>
        </header>
        <section>
          <Routes>
            <Route path="/dashboard" element={<Dashboard user={user} />} />
            <Route
              path="/profile"
              element={<Profile user={user} setUser={setUser} />}
            />
            <Route path="/catalog" element={<Catalog user={user} />} />
            <Route path="/orders" element={<Orders user={user} />} />
            <Route
              path="/orders/:id/reject"
              element={
                admin || staff ? <OrderReject /> : <Navigate to="/dashboard" />
              }
            />
            <Route
              path="/inventory"
              element={
                admin || staff ? <Inventory /> : <Navigate to="/dashboard" />
              }
            />
            <Route
              path="/inventory/:id/adjust"
              element={
                admin || staff ? (
                  <InventoryAdjust />
                ) : (
                  <Navigate to="/dashboard" />
                )
              }
            />
            <Route
              path="/products/new"
              element={admin ? <ProductForm /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/products/:id/edit"
              element={admin ? <ProductForm /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/products/archived"
              element={
                admin ? (
                  <Products canManage={admin} archived />
                ) : (
                  <Navigate to="/dashboard" />
                )
              }
            />
            <Route
              path="/products"
              element={
                admin || staff ? (
                  <Products canManage={admin} />
                ) : (
                  <Navigate to="/dashboard" />
                )
              }
            />
            <Route
              path="/categories/new"
              element={admin ? <CategoryForm /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/categories/:id/edit"
              element={admin ? <CategoryForm /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/categories"
              element={admin ? <Categories /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/customers"
              element={admin ? <Customers /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/users/new"
              element={admin ? <UserForm /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/users/:id/edit"
              element={admin ? <UserForm /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/users"
              element={admin ? <Users /> : <Navigate to="/dashboard" />}
            />
            <Route
              path="/verifications/:id/review"
              element={
                admin || staff ? (
                  <VerificationReview />
                ) : (
                  <Navigate to="/dashboard" />
                )
              }
            />
            <Route
              path="/verifications"
              element={
                admin || staff ? (
                  <Verifications />
                ) : (
                  <Navigate to="/dashboard" />
                )
              }
            />
            <Route
              path="/my-verification"
              element={
                user.role === "customer" ? (
                  <MyVerification />
                ) : (
                  <Navigate to="/dashboard" />
                )
              }
            />
            <Route
              path="/audit"
              element={admin ? <Audit /> : <Navigate to="/dashboard" />}
            />
            <Route path="/notifications" element={<Notifications />} />
            <Route path="*" element={<Navigate to="/dashboard" replace />} />
          </Routes>
        </section>
      </main>
    </div>
  );
}

function Page({ title, action, children }) {
  return (
    <>
      <div className="page-head">
        <h1>{title}</h1>
        {action}
      </div>
      {children}
    </>
  );
}
function useLoad(loader) {
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const reload = async () => {
    try {
      setData(await loader());
      setError("");
    } catch (e) {
      setError(e.response?.data?.message || "Could not load data.");
    }
  };
  useEffect(() => {
    reload();
  }, []);
  return { data, setData, error, reload };
}
function Dashboard({ user }) {
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState("");
  const { data, error } = useLoad(async () => {
    const [summary, inventory, orders, history] = await Promise.all([
      api.get("/dashboard"),
      api.get("/products", { params: { limit: 100 } }),
      api.get("/orders"),
      user.role === "customer"
        ? Promise.resolve({ data: [] })
        : api.get("/inventory/history"),
    ]);
    return {
      ...summary.data,
      products: inventory.data.items,
      recentOrders: orders.data,
      history: history.data,
    };
  });
  if (error) return <div className="alert error">{error}</div>;
  if (!data) return <div className="skeleton">Loading dashboard...</div>;
  const products = data.products.filter((product) => !product.isDeleted);
  const filtered = products.filter(
    (product) =>
      `${product.name} ${product.brand} ${product.category?.name}`
        .toLowerCase()
        .includes(query.toLowerCase()) &&
      (!category || product.category?.name === category),
  );
  const inStock = products.filter(
    (product) => product.quantity > product.lowStockThreshold,
  ).length;
  const lowStock = products.filter(
    (product) =>
      product.quantity > 0 && product.quantity <= product.lowStockThreshold,
  ).length;
  const outOfStock = products.filter(
    (product) => product.quantity === 0,
  ).length;
  const stockCount = Math.max(products.length, 1);
  const orderTrend = Array.from({ length: 7 }, (_, index) => {
    const date = new Date();
    date.setHours(0, 0, 0, 0);
    date.setDate(date.getDate() - (6 - index));
    const dateKey = date.toDateString();
    return {
      label: date.toLocaleDateString(undefined, { weekday: "short" }),
      value: data.recentOrders.filter(
        (order) => new Date(order.createdAt).toDateString() === dateKey,
      ).length,
    };
  });
  const orderScale = Math.max(
    3,
    Math.ceil(Math.max(...orderTrend.map((day) => day.value)) / 3) * 3,
  );
  const orderTicks = [
    orderScale,
    Math.round((orderScale * 2) / 3),
    Math.round(orderScale / 3),
    0,
  ];
  const orderPoints = orderTrend
    .map(
      (day, index) =>
        `${24 + index * 42},${72 - (day.value / orderScale) * 56}`,
    )
    .join(" ");
  const demandFor = (productId) =>
    data.recentOrders
      .flatMap((order) => order.items)
      .filter((item) => String(item.product) === String(productId))
      .reduce((total, item) => total + item.quantity, 0);
  const latestOrder = data.recentOrders[0];
  return (
    <div className="dashboard-page">
      <div className="dashboard-heading">
        <div>
          <p>OVERVIEW / INVENTORY</p>
          <h1>
            {user.role === "customer" ? "My dashboard" : "Inventory overview"}
          </h1>
        </div>
        <span className="date-stamp">● &nbsp; Live data</span>
      </div>
      <div className="dashboard-grid">
        <section className="dash-card order-card">
          <div className="card-title">
            Orders · 7 days{" "}
            <span className="order-total">{data.orders} total</span>
            <Link to="/orders" aria-label="View orders" title="View orders">
              ↗
            </Link>
          </div>
          <svg
            className="order-line-chart"
            viewBox="0 0 300 102"
            preserveAspectRatio="none"
            role="img"
            aria-label="Daily order request counts for the last seven days"
          >
            {orderTicks.map((tick, index) => {
              const y = 16 + index * 18.7;
              return (
                <g className="chart-grid-line" key={`${tick}-${index}`}>
                  <line x1="24" x2="294" y1={y} y2={y} />
                  <text x="1" y={y + 3}>
                    {tick}
                  </text>
                </g>
              );
            })}
            <polyline className="chart-trend-line" points={orderPoints} />
            {orderTrend.map((day, index) => (
              <g key={`${day.label}-${index}`}>
                <circle
                  className="chart-point"
                  cx={24 + index * 42}
                  cy={72 - (day.value / orderScale) * 56}
                  r="2.8"
                />
                <text
                  className="chart-day-label"
                  x={24 + index * 42}
                  y="88"
                  textAnchor="middle"
                >
                  {day.label}
                </text>
              </g>
            ))}
          </svg>
        </section>
        <section className="dash-card stock-card">
          <div className="card-title">
            Stock{" "}
            <Link
              to="/inventory"
              aria-label="View inventory"
              title="View inventory"
            >
              ↗
            </Link>
          </div>
          <div className="stock-chart">
            <div
              className="donut"
              style={{
                background: `conic-gradient(#101116 0 ${(inStock / stockCount) * 100}%, #ffad79 ${(inStock / stockCount) * 100}% ${((inStock + lowStock) / stockCount) * 100}%, #ff6232 ${((inStock + lowStock) / stockCount) * 100}% ${((inStock + lowStock + outOfStock) / stockCount) * 100}%, #6f2e21 0)`,
              }}
            >
              <div>
                {products.reduce((sum, product) => sum + product.quantity, 0)}
                <small>units</small>
              </div>
            </div>
            <div className="stock-legend">
              <span>
                <i className="dot in-stock" />
                In stock <b>{inStock}</b>
              </span>
              <span>
                <i className="dot low-stock" />
                Low stock <b>{lowStock}</b>
              </span>
              <span>
                <i className="dot out-stock" />
                Out of stock <b>{outOfStock}</b>
              </span>
            </div>
          </div>
        </section>
        <section className="dash-card history-card">
          <div className="card-title">
            Order history <Link to="/orders">↗</Link>
          </div>
          {latestOrder ? (
            <div className="latest-order">
              <div className="order-id">
                Order ID {latestOrder.orderNumber}
                <span className={`status-pill ${latestOrder.status}`}>
                  {label(latestOrder.status)}
                </span>
              </div>
              <div className="order-product">
                <div>
                  <strong>
                    {latestOrder.items[0]?.name || "Order request"}
                  </strong>
                  <small>{label(latestOrder.status)}</small>
                </div>
                <span className="product-orb">◉</span>
              </div>
              <div className="order-meta">
                <span>
                  <small>ORDERED BY</small>
                  <b>{latestOrder.customer?.fullName || user.name}</b>
                </span>
                <span>
                  <small>EST. TOTAL</small>
                  <b>
                    {money(
                      latestOrder.items.reduce(
                        (sum, item) => sum + item.quantity * item.unitPrice,
                        0,
                      ),
                    )}
                  </b>
                </span>
                <span>
                  <small>ORDER DATE</small>
                  <b>{new Date(latestOrder.createdAt).toLocaleDateString()}</b>
                </span>
              </div>
            </div>
          ) : (
            <p className="empty">No orders yet.</p>
          )}
        </section>
        <section className="dash-card logistics-card">
          <div className="card-title">
            Stock activity <Link to="/inventory">↗</Link>
          </div>
          <div className="activity-visual">
            <div className="activity-grid" />
            <div className="activity-orbit orbit-one" />
            <div className="activity-orbit orbit-two" />
            <span className="activity-point point-one" />
            <span className="activity-point point-two" />
            <span className="activity-point point-three" />
            <div className="activity-label">
              INVENTORY MOVEMENT <b>{data.history.length} adjustments</b>
            </div>
          </div>
          <div className="activity-foot">
            <span>Latest adjustments</span>
            <div>
              {data.history.slice(0, 3).map((entry) => (
                <span
                  className="mini-product"
                  key={entry._id}
                  title={`${entry.product?.name}: ${entry.newQuantity} units`}
                >
                  {entry.product?.name?.slice(0, 1) || "•"}
                </span>
              ))}
            </div>
          </div>
        </section>
        <section className="dash-card product-list-card">
          <div className="product-list-head">
            <h2>Product list</h2>
            <div className="product-filters">
              <input
                id="dashboard-product-search"
                placeholder="⌕  Search..."
                value={query}
                onChange={(event) => setQuery(event.target.value)}
              />
              <select
                aria-label="Filter by category"
                value={category}
                onChange={(event) => setCategory(event.target.value)}
              >
                <option value="">Category</option>
                {[
                  ...new Set(
                    products.map((p) => p.category?.name).filter(Boolean),
                  ),
                ].map((item) => (
                  <option key={item}>{item}</option>
                ))}
              </select>
              {user.role === "admin" && (
                <Link to="/products/new" title="Add product">
                  ＋
                </Link>
              )}
            </div>
          </div>
          <div className="dark-table-wrap">
            <table className="dark-table">
              <thead>
                <tr>
                  <th>Product</th>
                  <th>Brand</th>
                  <th>Category</th>
                  <th>Cost</th>
                  <th>On hand</th>
                  <th>On hand value</th>
                  <th>Demand</th>
                  {user.role === "admin" && <th>Action</th>}
                </tr>
              </thead>
              <tbody>
                {filtered.slice(0, 4).map((product) => {
                  const demand = demandFor(product._id);
                  return (
                    <tr key={product._id}>
                      <td>
                        <span className="product-thumb">
                          {product.image ? (
                            <ProductImage
                              image={product.image}
                              name={product.name}
                              className="product-thumb-image"
                            />
                          ) : (
                            <span className="product-thumb-fallback">
                              {product.name.slice(0, 1)}
                            </span>
                          )}
                        </span>
                        <span className="product-name">
                          {product.name}
                          <small>{product.model || product.brand}</small>
                        </span>
                      </td>
                      <td>{product.brand}</td>
                      <td>{product.category?.name || "—"}</td>
                      <td>{money(product.price)}</td>
                      <td>{product.quantity}</td>
                      <td>{money(product.price * product.quantity)}</td>
                      <td>
                        <span
                          className={`demand-pill ${demand > 0 ? "high" : product.quantity <= product.lowStockThreshold ? "low" : ""}`}
                        >
                          {demand > 0
                            ? "↑ High"
                            : product.quantity <= product.lowStockThreshold
                              ? "↓ Low"
                              : "Normal"}
                        </span>
                      </td>
                      {user.role === "admin" && (
                        <td>
                          <Link
                            className="row-action"
                            to={`/products/${product._id}/edit`}
                            aria-label={`Edit ${product.name}`}
                          >
                            Edit
                          </Link>
                        </td>
                      )}
                    </tr>
                  );
                })}
                {!filtered.length && (
                  <tr>
                    <td
                      colSpan={user.role === "admin" ? 8 : 7}
                      className="empty"
                    >
                      No matching products.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>
  );
}

function Catalog({ user }) {
  const [q, setQ] = useState("");
  const [cart, setCart] = useState({});
  const [message, setMessage] = useState("");
  const { data, error, reload } = useLoad(
    async () =>
      (await api.get("/products", { params: { limit: 100, q } })).data,
  );
  const submit = async () => {
    const items = Object.entries(cart)
      .filter(([, quantity]) => quantity > 0)
      .map(([product, quantity]) => ({ product, quantity }));
    if (!items.length) return setMessage("Select at least one product.");
    try {
      await api.post("/orders", {
        items,
        customerNotes: "Submitted through MERN catalog.",
      });
      setCart({});
      setMessage("Request submitted successfully.");
    } catch (e) {
      setMessage(e.response?.data?.message || "Could not submit request.");
    }
  };
  const products = data?.items || [];
  return (
    <Page
      title="Catalog"
      action={
        <button className="primary" onClick={submit}>
          Submit request
        </button>
      }
    >
      {message && <div className="alert">{message}</div>}
      <div className="toolbar">
        <input
          placeholder="Search catalog..."
          value={q}
          onChange={(e) => setQ(e.target.value)}
        />
        <button onClick={reload}>Search</button>
      </div>
      {error && <div className="alert error">{error}</div>}
      <div className="product-grid">
        {products.map((p) => (
          <article className="product-card" key={p._id}>
            <div className="product-art">
              <ProductImage
                image={p.image}
                name={p.name}
                className="product-card-image"
              />
              {user.role === "admin" && !p.image && (
                <Link
                  className="product-image-upload-cta"
                  to={`/products/${p._id}/edit`}
                  aria-label={`Upload an image for ${p.name}`}
                >
                  Upload image
                </Link>
              )}
            </div>
            <div className="product-body">
              <small>{p.category?.name}</small>
              <h3>{p.name}</h3>
              <p>{p.description}</p>
              <b>{money(p.price)}</b>
              <div className="stock">
                {p.quantity === 0 ? "Out of stock" : `${p.quantity} on record`}
              </div>
              {user.role === "customer" &&
                p.availability === "available" &&
                p.quantity > 0 && (
                  <input
                    type="number"
                    min="0"
                    max={p.quantity}
                    placeholder="Qty"
                    value={cart[p._id] || ""}
                    onChange={(e) =>
                      setCart({ ...cart, [p._id]: Number(e.target.value) })
                    }
                  />
                )}
            </div>
          </article>
        ))}
      </div>
    </Page>
  );
}

function Orders({ user }) {
  const { data, error, reload } = useLoad(
    async () => (await api.get("/orders")).data,
  );
  const [actionError, setActionError] = useState("");
  const update = async (id, status) => {
    setActionError("");
    try {
      await api.patch(`/orders/${id}/status`, { status });
      reload();
    } catch (e) {
      setActionError(e.response?.data?.message || "Could not update order.");
    }
  };
  const total = (order) =>
    order.items.reduce((sum, item) => sum + item.quantity * item.unitPrice, 0);
  return (
    <Page title="Order Requests">
      {(error || actionError) && (
        <div className="alert error">{error || actionError}</div>
      )}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Request</th>
              <th>Customer</th>
              <th>Status</th>
              <th>Total</th>
              <th>Submitted</th>
              {user.role !== "customer" && <th>Actions</th>}
            </tr>
          </thead>
          <tbody>
            {(data || []).map((order) => (
              <tr key={order._id}>
                <td>{order.orderNumber}</td>
                <td>{order.customer?.fullName || "Customer"}</td>
                <td>
                  <span className={`badge ${order.status}`}>
                    {label(order.status)}
                  </span>
                </td>
                <td>{money(total(order))}</td>
                <td>{new Date(order.createdAt).toLocaleDateString()}</td>
                {user.role !== "customer" && (
                  <td className="actions">
                    <button onClick={() => update(order._id, "under_review")}>
                      Review
                    </button>
                    <button
                      onClick={() =>
                        update(order._id, "approved_for_simulation")
                      }
                    >
                      Approve
                    </button>
                    <Link
                      className="row-action danger"
                      to={`/orders/${order._id}/reject`}
                    >
                      Reject
                    </Link>
                  </td>
                )}
              </tr>
            ))}
            {!data?.length && (
              <tr>
                <td colSpan="6" className="empty">
                  No order requests.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function OrderReject() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { data: order, error: loadError } = useLoad(
    async () => (await api.get(`/orders/${id}`)).data,
  );
  const [reason, setReason] = useState("");
  const [error, setError] = useState("");
  const [saving, setSaving] = useState(false);
  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");
    try {
      await api.patch(`/orders/${id}/status`, {
        status: "rejected",
        rejectionReason: reason,
      });
      navigate("/orders");
    } catch (e) {
      setError(e.response?.data?.message || "Could not reject order.");
    } finally {
      setSaving(false);
    }
  };
  if (loadError) return <div className="alert error">{loadError}</div>;
  if (!order) return <div className="loading">Loading order...</div>;
  return (
    <Page title={`Reject ${order.orderNumber}`}>
      {error && <div className="alert error">{error}</div>}
      <form className="record-form" onSubmit={submit}>
        <p>
          Provide a reason for rejecting this request. The reason will be
          recorded with the order.
        </p>
        <label className="form-field">
          Rejection reason
          <textarea
            value={reason}
            onChange={(event) => setReason(event.target.value)}
            minLength="3"
            maxLength="1000"
            rows="5"
            required
          />
        </label>
        <div className="product-form-actions">
          <Link to="/orders">Cancel</Link>
          <button className="primary danger" disabled={saving}>
            {saving ? "Saving..." : "Reject order"}
          </button>
        </div>
      </form>
    </Page>
  );
}

function Inventory() {
  const [tab, setTab] = useState("stock");
  const { data: products, error: productError } = useLoad(
    async () => (await api.get("/products", { params: { limit: 100 } })).data,
  );
  const { data: history, error: historyError } = useLoad(
    async () => (await api.get("/inventory/history")).data,
  );
  return (
    <Page
      title="Inventory Management"
      action={
        <div className="tabs">
          <button
            className={tab === "stock" ? "active" : ""}
            onClick={() => setTab("stock")}
          >
            Stock levels
          </button>
          <button
            className={tab === "history" ? "active" : ""}
            onClick={() => setTab("history")}
          >
            Adjustment history
          </button>
        </div>
      }
    >
      {(productError || (tab === "history" && historyError)) && (
        <div className="alert error">{productError || historyError}</div>
      )}
      {tab === "stock" ? (
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Product</th>
                <th>Category</th>
                <th>On record</th>
                <th>Alert level</th>
                <th>State</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              {(products?.items || [])
                .filter((p) => !p.isDeleted)
                .map((p) => (
                  <tr key={p._id}>
                    <td>{p.name}</td>
                    <td>{p.category?.name}</td>
                    <td>{p.quantity}</td>
                    <td>{p.lowStockThreshold}</td>
                    <td>
                      <span
                        className={`badge ${p.quantity <= p.lowStockThreshold ? "pending" : "approved_for_simulation"}`}
                      >
                        {p.quantity === 0
                          ? "Out of stock"
                          : p.quantity <= p.lowStockThreshold
                            ? "Low stock"
                            : "OK"}
                      </span>
                    </td>
                    <td>
                      <Link
                        className="row-action"
                        to={`/inventory/${p._id}/adjust`}
                      >
                        Adjust
                      </Link>
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>
      ) : (
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Product</th>
                <th>Previous</th>
                <th>New</th>
                <th>User</th>
                <th>Reason</th>
              </tr>
            </thead>
            <tbody>
              {(history || []).map((item) => (
                <tr key={item._id}>
                  <td>{new Date(item.createdAt).toLocaleString()}</td>
                  <td>{item.product?.name}</td>
                  <td>{item.previousQuantity}</td>
                  <td>{item.newQuantity}</td>
                  <td>{item.user?.fullName}</td>
                  <td>{item.reason}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </Page>
  );
}

function InventoryAdjust() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { data: product, error: loadError } = useLoad(
    async () => (await api.get(`/products/${id}`)).data,
  );
  const [quantity, setQuantity] = useState("");
  const [reason, setReason] = useState("");
  const [error, setError] = useState("");
  const [saving, setSaving] = useState(false);
  useEffect(() => {
    if (product) setQuantity(String(product.quantity));
  }, [product]);
  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");
    try {
      await api.post(`/products/${id}/adjust`, {
        quantity: Number(quantity),
        reason,
      });
      navigate("/inventory");
    } catch (e) {
      setError(e.response?.data?.message || "Could not adjust inventory.");
    } finally {
      setSaving(false);
    }
  };
  if (loadError) return <div className="alert error">{loadError}</div>;
  if (!product) return <div className="loading">Loading product...</div>;
  return (
    <Page title={`Adjust ${product.name}`}>
      {error && <div className="alert error">{error}</div>}
      <form className="record-form" onSubmit={submit}>
        <p>
          Current quantity: <strong>{product.quantity}</strong>
        </p>
        <label className="form-field">
          New quantity
          <input
            type="number"
            min="0"
            max="100000"
            step="1"
            value={quantity}
            onChange={(event) => setQuantity(event.target.value)}
            required
          />
        </label>
        <label className="form-field">
          Reason
          <textarea
            value={reason}
            onChange={(event) => setReason(event.target.value)}
            minLength="3"
            maxLength="500"
            rows="4"
            required
          />
        </label>
        <div className="product-form-actions">
          <Link to="/inventory">Cancel</Link>
          <button className="primary" disabled={saving}>
            {saving ? "Saving..." : "Save adjustment"}
          </button>
        </div>
      </form>
    </Page>
  );
}

function Products({ canManage, archived = false }) {
  const [confirmId, setConfirmId] = useState("");
  const [error, setError] = useState("");
  const {
    data,
    error: loadError,
    reload,
  } = useLoad(
    async () =>
      (
        await api.get("/products", {
          params: { limit: 100, ...(archived ? { archived: "1" } : {}) },
        })
      ).data,
  );
  const remove = async (product) => {
    setError("");
    try {
      await api.delete(`/products/${product._id}`);
      setConfirmId("");
      reload();
    } catch (e) {
      setError(e.response?.data?.message || "Could not archive product.");
    }
  };
  const restore = async (product) => {
    setError("");
    try {
      await api.post(`/products/${product._id}/restore`);
      reload();
    } catch (e) {
      setError(e.response?.data?.message || "Could not restore product.");
    }
  };
  return (
    <Page
      title={archived ? "Archived Products" : "Product Records"}
      action={
        <div className="page-actions">
          {canManage && (
            <Link
              className="row-action"
              to={archived ? "/products" : "/products/archived"}
            >
              {archived ? "Active products" : "Archived products"}
            </Link>
          )}
          {canManage && !archived && (
            <Link className="primary" to="/products/new">
              Add product
            </Link>
          )}
        </div>
      }
    >
      {(error || loadError) && (
        <div className="alert error">{error || loadError}</div>
      )}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Category</th>
              <th>Price</th>
              <th>On record</th>
              <th>Availability</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            {(data?.items || []).map((p) => (
              <tr key={p._id}>
                <td>
                  <span className="product-thumb">
                    {p.image ? (
                      <ProductImage
                        image={p.image}
                        name={p.name}
                        className="product-thumb-image"
                      />
                    ) : (
                      <span className="product-thumb-fallback">
                        {p.name.slice(0, 1)}
                      </span>
                    )}
                  </span>
                  {p.name}
                  <div className="muted">
                    {p.brand} {p.model}
                  </div>
                </td>
                <td>{p.category?.name}</td>
                <td>{money(p.price)}</td>
                <td>{p.quantity}</td>
                <td>
                  <span className={`badge ${p.availability}`}>
                    {label(p.availability)}
                  </span>
                </td>
                <td className="actions product-row-actions">
                  {archived
                    ? canManage && (
                        <button onClick={() => restore(p)}>Restore</button>
                      )
                    : canManage &&
                      (confirmId === p._id ? (
                        <span className="confirm-action">
                          <span>Archive?</span>
                          <button onClick={() => remove(p)}>Confirm</button>
                          <button onClick={() => setConfirmId("")}>
                            Cancel
                          </button>
                        </span>
                      ) : (
                        <>
                          <Link
                            className="row-action"
                            to={`/products/${p._id}/edit`}
                          >
                            Edit
                          </Link>
                          <button
                            className="danger"
                            onClick={() => setConfirmId(p._id)}
                          >
                            Archive
                          </button>
                        </>
                      ))}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function ProductForm() {
  const { id } = useParams();
  const navigate = useNavigate();
  const [categories, setCategories] = useState([]);
  const [form, setForm] = useState({
    name: "",
    category: "",
    brand: "Nerf",
    model: "",
    description: "",
    price: "",
    quantity: "0",
    lowStockThreshold: "5",
    availability: "available",
    image: "",
  });
  const [imageFile, setImageFile] = useState(null);
  const [filePreview, setFilePreview] = useState("");
  const [removeImage, setRemoveImage] = useState(false);
  const imageInput = useRef(null);
  const [loading, setLoading] = useState(Boolean(id));
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    let active = true;
    Promise.all([
      api.get("/categories"),
      id ? api.get(`/products/${id}`) : Promise.resolve({ data: null }),
    ])
      .then(([categoryResponse, productResponse]) => {
        if (!active) return;
        setCategories(categoryResponse.data);
        if (productResponse.data) {
          const product = productResponse.data;
          setForm({
            name: product.name || "",
            category: product.category?._id || product.category || "",
            brand: product.brand || "Nerf",
            model: product.model || "",
            description: product.description || "",
            price: String(product.price ?? ""),
            quantity: String(product.quantity ?? 0),
            lowStockThreshold: String(product.lowStockThreshold ?? 5),
            availability: product.availability || "available",
            image: product.image || "",
          });
        } else if (categoryResponse.data[0]) {
          setForm((current) => ({
            ...current,
            category: categoryResponse.data[0]._id,
          }));
        }
      })
      .catch((requestError) => {
        if (active)
          setError(
            requestError.response?.data?.message ||
              "Could not load product form.",
          );
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [id]);

  useEffect(() => {
    if (!imageFile) {
      setFilePreview("");
      return undefined;
    }
    const previewUrl = URL.createObjectURL(imageFile);
    setFilePreview(previewUrl);
    return () => URL.revokeObjectURL(previewUrl);
  }, [imageFile]);

  const change = (event) =>
    setForm((current) => ({
      ...current,
      [event.target.name]: event.target.value,
    }));
  const selectImage = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    const validationError = imageFileError(file);
    if (validationError) {
      setError(validationError);
      event.target.value = "";
      return;
    }
    setError("");
    setRemoveImage(false);
    setImageFile(file);
  };
  const clearImageSelection = () => {
    setImageFile(null);
    if (imageInput.current) imageInput.current.value = "";
  };
  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");
    const payload = {
      ...form,
      price: Number(form.price),
      lowStockThreshold: Number(form.lowStockThreshold),
    };
    if (id) delete payload.quantity;
    else payload.quantity = Number(form.quantity);
    delete payload.image;
    const body = new FormData();
    Object.entries(payload).forEach(([key, value]) => body.append(key, value));
    if (imageFile) body.append("image", imageFile);
    if (removeImage) body.append("removeImage", "true");
    try {
      if (id) await api.put(`/products/${id}`, body);
      else await api.post("/products", body);
      navigate("/products");
    } catch (requestError) {
      setError(
        requestError.response?.data?.errors?.join(" ") ||
          requestError.response?.data?.message ||
          "Could not save product.",
      );
    } finally {
      setSaving(false);
    }
  };

  if (loading) return <div className="loading">Loading product...</div>;
  return (
    <div className="product-form-page">
      <div className="form-breadcrumb">
        <Link to="/products">Products</Link>
        <span>/</span>
        <span>{id ? "Edit product" : "Add product"}</span>
      </div>
      <div className="form-page-heading">
        <div>
          <p>PRODUCT MANAGEMENT</p>
          <h1>{id ? "Edit product" : "Add product"}</h1>
          <span>Enter the product details for your inventory.</span>
        </div>
        <Link className="form-back" to="/products">
          ← Back to products
        </Link>
      </div>
      {error && <div className="alert error">{error}</div>}
      <form className="product-form" onSubmit={submit}>
        <div className="form-section-title">
          <span>01</span>
          <div>
            <h2>Product information</h2>
            <p>Basic details used across your product catalog.</p>
          </div>
        </div>
        <div className="product-form-grid">
          <label className="form-field">
            Product name
            <input
              name="name"
              value={form.name}
              onChange={change}
              minLength="2"
              maxLength="120"
              required
              placeholder="e.g. Elite 2.0 Commander"
            />
          </label>
          <label className="form-field">
            Category
            <select
              name="category"
              value={form.category}
              onChange={change}
              required
            >
              <option value="" disabled>
                Select a category
              </option>
              {categories.map((item) => (
                <option value={item._id} key={item._id}>
                  {item.name}
                </option>
              ))}
            </select>
          </label>
          <label className="form-field">
            Brand
            <input
              name="brand"
              value={form.brand}
              onChange={change}
              maxLength="60"
              required
            />
          </label>
          <label className="form-field">
            Model <span className="optional">(optional)</span>
            <input
              name="model"
              value={form.model}
              onChange={change}
              maxLength="60"
              placeholder="e.g. RD-6"
            />
          </label>
          <label className="form-field full-width">
            Description <span className="optional">(optional)</span>
            <textarea
              name="description"
              value={form.description}
              onChange={change}
              maxLength="2000"
              rows="4"
              placeholder="Add a short product description"
            />
          </label>
        </div>
        <div className="product-image-editor">
          <div className="product-image-preview">
            <ProductImage
              image={filePreview || (removeImage ? "" : form.image)}
              name={form.name}
            />
          </div>
          <div className="product-image-controls">
            <label className="form-field">
              Product image
              <input
                ref={imageInput}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                onChange={selectImage}
              />
            </label>
            <p>JPG, PNG, or WEBP. Maximum file size: 2 MB.</p>
            {imageFile && (
              <button type="button" onClick={clearImageSelection}>
                Clear selected image
              </button>
            )}
            {!imageFile && form.image && !removeImage && (
              <button type="button" onClick={() => setRemoveImage(true)}>
                Remove current image
              </button>
            )}
            {removeImage && (
              <button type="button" onClick={() => setRemoveImage(false)}>
                Keep current image
              </button>
            )}
          </div>
        </div>
        <div className="form-section-title inventory-title">
          <span>02</span>
          <div>
            <h2>Pricing and inventory</h2>
            <p>Set a display price and current stock information.</p>
          </div>
        </div>
        <div className="product-form-grid">
          <label className="form-field">
            Display price (PHP)
            <input
              name="price"
              type="number"
              min="0"
              max="9999999"
              step="0.01"
              value={form.price}
              onChange={change}
              required
            />
          </label>
          <label className="form-field">
            Quantity on hand
            <input
              name="quantity"
              type="number"
              min="0"
              max="100000"
              step="1"
              value={form.quantity}
              onChange={change}
              required
              disabled={Boolean(id)}
            />
            {id && (
              <span className="optional">
                Use Inventory Management to make logged stock changes.
              </span>
            )}
          </label>
          <label className="form-field">
            Low-stock alert level
            <input
              name="lowStockThreshold"
              type="number"
              min="0"
              max="100000"
              step="1"
              value={form.lowStockThreshold}
              onChange={change}
              required
            />
          </label>
          <label className="form-field">
            Availability
            <select
              name="availability"
              value={form.availability}
              onChange={change}
            >
              <option value="available">Available</option>
              <option value="unavailable">Unavailable</option>
              <option value="discontinued">Discontinued</option>
            </select>
          </label>
        </div>
        <div className="product-form-actions">
          <Link to="/products">Cancel</Link>
          <button className="primary" type="submit" disabled={saving}>
            {saving ? "Saving..." : id ? "Save changes" : "Create product"}
          </button>
        </div>
      </form>
    </div>
  );
}

function Categories() {
  const { data, error, reload } = useLoad(
    async () => (await api.get("/categories")).data,
  );
  const [confirmId, setConfirmId] = useState("");
  const [actionError, setActionError] = useState("");
  const remove = async (category) => {
    setActionError("");
    try {
      await api.delete(`/categories/${category._id}`);
      setConfirmId("");
      reload();
    } catch (e) {
      setActionError(e.response?.data?.message || "Could not delete category.");
    }
  };
  return (
    <Page
      title="Categories"
      action={
        <Link className="primary" to="/categories/new">
          Add category
        </Link>
      }
    >
      {(error || actionError) && (
        <div className="alert error">{error || actionError}</div>
      )}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Image</th>
              <th>Name</th>
              <th>Description</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            {(data || []).map((c) => (
              <tr key={c._id}>
                <td>
                  <span className="category-image-thumb">
                    {c.image ? (
                      <ProductImage
                        image={c.image}
                        name={c.name}
                        altText={`${c.name} category image`}
                        className="category-image-thumb-img"
                      />
                    ) : (
                      <span className="category-image-fallback">
                        {c.name.slice(0, 1)}
                      </span>
                    )}
                  </span>
                </td>
                <td>{c.name}</td>
                <td>{c.description}</td>
                <td className="actions">
                  {confirmId === c._id ? (
                    <span className="confirm-action">
                      <span>Delete?</span>
                      <button className="danger" onClick={() => remove(c)}>
                        Confirm
                      </button>
                      <button onClick={() => setConfirmId("")}>Cancel</button>
                    </span>
                  ) : (
                    <>
                      <Link
                        className="row-action"
                        to={`/categories/${c._id}/edit`}
                      >
                        Edit
                      </Link>
                      <button
                        className="danger"
                        onClick={() => setConfirmId(c._id)}
                      >
                        Delete
                      </button>
                    </>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function CategoryForm() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { data, error: loadError } = useLoad(async () => {
    if (!id) return null;
    const categories = (await api.get("/categories")).data;
    const category = categories.find((item) => item._id === id);
    if (!category) throw new Error("Category not found.");
    return category;
  });
  const [form, setForm] = useState({ name: "", description: "" });
  const [imageFile, setImageFile] = useState(null);
  const [filePreview, setFilePreview] = useState("");
  const [removeImage, setRemoveImage] = useState(false);
  const imageInput = useRef(null);
  const [error, setError] = useState("");
  const [saving, setSaving] = useState(false);
  useEffect(() => {
    if (data)
      setForm({ name: data.name || "", description: data.description || "" });
  }, [data]);
  useEffect(() => {
    if (!imageFile) {
      setFilePreview("");
      return undefined;
    }
    const previewUrl = URL.createObjectURL(imageFile);
    setFilePreview(previewUrl);
    return () => URL.revokeObjectURL(previewUrl);
  }, [imageFile]);
  const selectImage = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;
    const validationError = imageFileError(file);
    if (validationError) {
      setError(validationError);
      event.target.value = "";
      return;
    }
    setError("");
    setRemoveImage(false);
    setImageFile(file);
  };
  const clearImageSelection = () => {
    setImageFile(null);
    if (imageInput.current) imageInput.current.value = "";
  };
  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");
    const body = new FormData();
    Object.entries(form).forEach(([key, value]) => body.append(key, value));
    if (imageFile) body.append("image", imageFile);
    if (removeImage) body.append("removeImage", "true");
    try {
      if (id) await api.put(`/categories/${id}`, body);
      else await api.post("/categories", body);
      navigate("/categories");
    } catch (e) {
      setError(e.response?.data?.message || "Could not save category.");
    } finally {
      setSaving(false);
    }
  };
  if (loadError) return <div className="alert error">{loadError}</div>;
  if (id && !data) return <div className="loading">Loading category...</div>;
  const categoryPreviewImage =
    filePreview || (removeImage ? "" : data?.image || "");
  return (
    <Page title={id ? "Edit Category" : "Add Category"}>
      {error && <div className="alert error">{error}</div>}
      <form className="record-form" onSubmit={submit}>
        <label className="form-field">
          Category name
          <input
            value={form.name}
            onChange={(event) => setForm({ ...form, name: event.target.value })}
            minLength="2"
            maxLength="80"
            required
          />
        </label>
        <label className="form-field">
          Description
          <textarea
            value={form.description}
            onChange={(event) =>
              setForm({ ...form, description: event.target.value })
            }
            maxLength="500"
            rows="4"
          />
        </label>
        <div className="product-image-editor category-image-editor">
          <div className="product-image-preview">
            {categoryPreviewImage ? (
              <ProductImage
                image={categoryPreviewImage}
                name={form.name}
                altText={
                  form.name
                    ? `${form.name} category image preview`
                    : "Category image preview"
                }
              />
            ) : (
              <span className="category-image-editor-fallback">
                {form.name.trim().slice(0, 1).toUpperCase() || "C"}
              </span>
            )}
          </div>
          <div className="product-image-controls">
            <label className="form-field">
              Category image
              <input
                ref={imageInput}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                onChange={selectImage}
              />
            </label>
            <p>JPG, PNG, or WEBP. Maximum file size: 2 MB.</p>
            {imageFile && (
              <button type="button" onClick={clearImageSelection}>
                Clear selected image
              </button>
            )}
            {!imageFile && data?.image && !removeImage && (
              <button type="button" onClick={() => setRemoveImage(true)}>
                Remove current image
              </button>
            )}
            {removeImage && (
              <button type="button" onClick={() => setRemoveImage(false)}>
                Keep current image
              </button>
            )}
          </div>
        </div>
        <div className="product-form-actions">
          <Link to="/categories">Cancel</Link>
          <button className="primary" disabled={saving}>
            {saving ? "Saving..." : "Save category"}
          </button>
        </div>
      </form>
    </Page>
  );
}

function Customers() {
  const { data, error } = useLoad(async () => (await api.get("/users")).data);
  const users = (data || []).filter((u) => u.role === "customer");
  return (
    <Page title="Customers">
      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Address</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            {users.map((u) => (
              <tr key={u._id}>
                <td>{u.fullName}</td>
                <td>{u.email}</td>
                <td>{u.phone || "-"}</td>
                <td>{u.address || "-"}</td>
                <td>
                  <span className={`badge ${u.status}`}>{label(u.status)}</span>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function Users() {
  const { data, error } = useLoad(async () => (await api.get("/users")).data);
  return (
    <Page
      title="Staff and Admin Accounts"
      action={
        <Link className="primary" to="/users/new">
          Add account
        </Link>
      }
    >
      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            {(data || [])
              .filter((u) => u.role !== "customer")
              .map((u) => (
                <tr key={u._id}>
                  <td>{u.fullName}</td>
                  <td>{u.email}</td>
                  <td>{label(u.role)}</td>
                  <td>
                    <span className={`badge ${u.status}`}>
                      {label(u.status)}
                    </span>
                  </td>
                  <td>
                    <Link className="row-action" to={`/users/${u._id}/edit`}>
                      Edit
                    </Link>
                  </td>
                </tr>
              ))}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function UserForm() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { data: existing, error: loadError } = useLoad(async () =>
    id ? (await api.get(`/users/${id}`)).data : null,
  );
  const [form, setForm] = useState({
    fullName: "",
    email: "",
    role: "staff",
    status: "active",
    phone: "",
    address: "",
    password: "",
  });
  const [error, setError] = useState("");
  const [saving, setSaving] = useState(false);
  useEffect(() => {
    if (existing)
      setForm((current) => ({
        ...current,
        fullName: existing.fullName || "",
        email: existing.email || "",
        role: existing.role || "staff",
        status: existing.status || "active",
        phone: existing.phone || "",
        address: existing.address || "",
      }));
  }, [existing]);
  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");
    const payload = { ...form };
    if (!payload.password) delete payload.password;
    try {
      if (id) await api.patch(`/users/${id}`, payload);
      else await api.post("/users", payload);
      navigate("/users");
    } catch (e) {
      setError(e.response?.data?.message || "Could not save account.");
    } finally {
      setSaving(false);
    }
  };
  if (loadError) return <div className="alert error">{loadError}</div>;
  if (id && !existing) return <div className="loading">Loading account...</div>;
  return (
    <Page title={id ? "Edit Account" : "Create Account"}>
      {error && <div className="alert error">{error}</div>}
      <form className="record-form" onSubmit={submit}>
        <div className="product-form-grid">
          <label className="form-field">
            Full name
            <input
              value={form.fullName}
              onChange={(event) =>
                setForm({ ...form, fullName: event.target.value })
              }
              minLength="2"
              maxLength="100"
              required
            />
          </label>
          <label className="form-field">
            Email
            <input
              type="email"
              value={form.email}
              onChange={(event) =>
                setForm({ ...form, email: event.target.value })
              }
              required
            />
          </label>
          <label className="form-field">
            Role
            <select
              value={form.role}
              onChange={(event) =>
                setForm({ ...form, role: event.target.value })
              }
            >
              <option value="admin">Admin</option>
              <option value="staff">Staff</option>
              <option value="customer">Customer</option>
            </select>
          </label>
          <label className="form-field">
            Status
            <select
              value={form.status}
              onChange={(event) =>
                setForm({ ...form, status: event.target.value })
              }
            >
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="suspended">Suspended</option>
            </select>
          </label>
          <label className="form-field">
            Phone
            <input
              value={form.phone}
              onChange={(event) =>
                setForm({ ...form, phone: event.target.value })
              }
              maxLength="30"
            />
          </label>
          <label className="form-field full-width">
            Address
            <textarea
              value={form.address}
              onChange={(event) =>
                setForm({ ...form, address: event.target.value })
              }
              maxLength="500"
              rows="3"
            />
          </label>
          <label className="form-field full-width">
            {id ? "Set new password (optional)" : "Temporary password"}
            <input
              type="password"
              autoComplete="new-password"
              value={form.password}
              onChange={(event) =>
                setForm({ ...form, password: event.target.value })
              }
              minLength="12"
              required={!id}
            />
          </label>
        </div>
        <p className="form-hint">
          Passwords must contain at least 12 characters, including uppercase,
          lowercase, a number, and a symbol.
        </p>
        <div className="product-form-actions">
          <Link to="/users">Cancel</Link>
          <button className="primary" disabled={saving}>
            {saving ? "Saving..." : "Save account"}
          </button>
        </div>
      </form>
    </Page>
  );
}

function Verifications() {
  const { data, error } = useLoad(
    async () => (await api.get("/verifications")).data,
  );
  return (
    <Page title="Verification Requests">
      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Customer</th>
              <th>Type</th>
              <th>Status</th>
              <th>Customer note</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            {(data || []).map((v) => (
              <tr key={v._id}>
                <td>{v.user?.fullName}</td>
                <td>{v.verificationType}</td>
                <td>
                  <span className={`badge ${v.status}`}>{label(v.status)}</span>
                </td>
                <td>{v.customerNote || "-"}</td>
                <td>
                  <Link
                    className="row-action"
                    to={`/verifications/${v._id}/review`}
                  >
                    Review
                  </Link>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function VerificationReview() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { data: record, error: loadError } = useLoad(
    async () => (await api.get(`/verifications/${id}`)).data,
  );
  const [status, setStatus] = useState("pending_review");
  const [remarks, setRemarks] = useState("");
  const [error, setError] = useState("");
  const [saving, setSaving] = useState(false);
  useEffect(() => {
    if (record) {
      setStatus(record.status);
      setRemarks(record.remarks || "");
    }
  }, [record]);
  const submit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setError("");
    try {
      await api.patch(`/verifications/${id}`, { status, remarks });
      navigate("/verifications");
    } catch (e) {
      setError(
        e.response?.data?.message || "Could not save verification review.",
      );
    } finally {
      setSaving(false);
    }
  };
  if (loadError) return <div className="alert error">{loadError}</div>;
  if (!record) return <div className="loading">Loading verification...</div>;
  return (
    <Page title="Review Verification">
      {error && <div className="alert error">{error}</div>}
      <form className="record-form" onSubmit={submit}>
        <p>
          <strong>{record.user?.fullName || "Customer"}</strong> ·{" "}
          {record.verificationType}
        </p>
        <p>Customer note: {record.customerNote || "No note provided."}</p>
        <label className="form-field">
          Decision
          <select
            value={status}
            onChange={(event) => setStatus(event.target.value)}
          >
            <option value="pending_review">Pending review</option>
            <option value="verified">Verified</option>
            <option value="rejected">Rejected</option>
          </select>
        </label>
        <label className="form-field">
          Review remarks
          <textarea
            value={remarks}
            onChange={(event) => setRemarks(event.target.value)}
            maxLength="1000"
            rows="4"
          />
        </label>
        <div className="product-form-actions">
          <Link to="/verifications">Cancel</Link>
          <button className="primary" disabled={saving}>
            {saving ? "Saving..." : "Save review"}
          </button>
        </div>
      </form>
    </Page>
  );
}

function MyVerification() {
  const [customerNote, setCustomerNote] = useState("");
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");
  const {
    data,
    error: loadError,
    reload,
  } = useLoad(async () => (await api.get("/verifications/me")).data);
  const submit = async (event) => {
    event.preventDefault();
    setError("");
    setMessage("");
    try {
      await api.post("/verifications", { customerNote });
      setCustomerNote("");
      setMessage("Your verification request was submitted.");
      reload();
    } catch (e) {
      setError(e.response?.data?.message || "Could not submit verification.");
    }
  };
  const pending = (data || []).some(
    (record) => record.status === "pending_review",
  );
  return (
    <Page title="My Verification">
      {message && <div className="alert">{message}</div>}
      {error && <div className="alert error">{error}</div>}
      {loadError && <div className="alert error">{loadError}</div>}
      {!pending && (
        <form className="record-form" onSubmit={submit}>
          <p>
            Submit a mock age declaration for staff review. Do not enter
            sensitive personal information.
          </p>
          <label className="form-field">
            Note for the reviewer
            <textarea
              value={customerNote}
              onChange={(event) => setCustomerNote(event.target.value)}
              maxLength="500"
              rows="3"
            />
          </label>
          <div className="product-form-actions">
            <button className="primary">Submit verification</button>
          </div>
        </form>
      )}
      <h2 className="section-heading">Verification history</h2>
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Submitted</th>
              <th>Status</th>
              <th>Note</th>
              <th>Reviewer remarks</th>
            </tr>
          </thead>
          <tbody>
            {(data || []).map((record) => (
              <tr key={record._id}>
                <td>{new Date(record.createdAt).toLocaleString()}</td>
                <td>
                  <span className={`badge ${record.status}`}>
                    {label(record.status)}
                  </span>
                </td>
                <td>{record.customerNote || "-"}</td>
                <td>{record.remarks || "-"}</td>
              </tr>
            ))}
            {!data?.length && (
              <tr>
                <td colSpan="4" className="empty">
                  No verification requests yet.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function Profile({ user, setUser }) {
  const { data: profile, error: loadError } = useLoad(
    async () => (await api.get("/auth/me")).data,
  );
  const [form, setForm] = useState({
    fullName: "",
    email: "",
    phone: "",
    address: "",
  });
  const [passwordForm, setPasswordForm] = useState({
    currentPassword: "",
    newPassword: "",
    confirmPassword: "",
  });
  const [profileError, setProfileError] = useState("");
  const [passwordError, setPasswordError] = useState("");
  const [message, setMessage] = useState("");
  const [savingProfile, setSavingProfile] = useState(false);
  const [savingPassword, setSavingPassword] = useState(false);
  useEffect(() => {
    if (profile)
      setForm({
        fullName: profile.name || "",
        email: profile.email || "",
        phone: profile.phone || "",
        address: profile.address || "",
      });
  }, [profile]);
  const updateProfile = async (event) => {
    event.preventDefault();
    setSavingProfile(true);
    setProfileError("");
    setMessage("");
    try {
      const { data } = await api.patch("/auth/profile", form);
      setUser(data);
      localStorage.setItem("nerfops_user", JSON.stringify(data));
      setMessage("Profile details saved.");
    } catch (e) {
      setProfileError(
        e.response?.data?.message || "Could not save your profile.",
      );
    } finally {
      setSavingProfile(false);
    }
  };
  const updatePassword = async (event) => {
    event.preventDefault();
    setSavingPassword(true);
    setPasswordError("");
    setMessage("");
    if (passwordForm.newPassword !== passwordForm.confirmPassword) {
      setPasswordError("New password and confirmation do not match.");
      setSavingPassword(false);
      return;
    }
    try {
      await api.patch("/auth/password", {
        currentPassword: passwordForm.currentPassword,
        newPassword: passwordForm.newPassword,
      });
      setPasswordForm({
        currentPassword: "",
        newPassword: "",
        confirmPassword: "",
      });
      setMessage("Password changed successfully.");
    } catch (e) {
      setPasswordError(
        e.response?.data?.message || "Could not change your password.",
      );
    } finally {
      setSavingPassword(false);
    }
  };
  if (loadError) return <div className="alert error">{loadError}</div>;
  if (!profile) return <div className="loading">Loading profile...</div>;
  return (
    <Page title="Profile Settings">
      <p className="profile-caption">
        Signed in as {user.email} · {label(user.role)}
      </p>
      {message && <div className="alert">{message}</div>}
      {profileError && <div className="alert error">{profileError}</div>}
      <form className="record-form" onSubmit={updateProfile}>
        <h2>Personal information</h2>
        <div className="product-form-grid">
          <label className="form-field">
            Full name
            <input
              value={form.fullName}
              onChange={(event) =>
                setForm({ ...form, fullName: event.target.value })
              }
              minLength="2"
              maxLength="100"
              required
            />
          </label>
          <label className="form-field">
            Email address
            <input
              type="email"
              value={form.email}
              onChange={(event) =>
                setForm({ ...form, email: event.target.value })
              }
              required
            />
          </label>
          <label className="form-field">
            Phone number
            <input
              value={form.phone}
              onChange={(event) =>
                setForm({ ...form, phone: event.target.value })
              }
              maxLength="30"
            />
          </label>
          <label className="form-field full-width">
            Address
            <textarea
              value={form.address}
              onChange={(event) =>
                setForm({ ...form, address: event.target.value })
              }
              maxLength="500"
              rows="3"
            />
          </label>
        </div>
        <div className="product-form-actions">
          <button className="primary" disabled={savingProfile}>
            {savingProfile ? "Saving..." : "Save profile"}
          </button>
        </div>
      </form>
      {passwordError && <div className="alert error">{passwordError}</div>}
      <form className="record-form password-form" onSubmit={updatePassword}>
        <h2>Change password</h2>
        <label className="form-field">
          Current password
          <input
            type="password"
            autoComplete="current-password"
            value={passwordForm.currentPassword}
            onChange={(event) =>
              setPasswordForm({
                ...passwordForm,
                currentPassword: event.target.value,
              })
            }
            required
          />
        </label>
        <div className="product-form-grid">
          <label className="form-field">
            New password
            <input
              type="password"
              autoComplete="new-password"
              value={passwordForm.newPassword}
              onChange={(event) =>
                setPasswordForm({
                  ...passwordForm,
                  newPassword: event.target.value,
                })
              }
              minLength="12"
              required
            />
          </label>
          <label className="form-field">
            Confirm new password
            <input
              type="password"
              autoComplete="new-password"
              value={passwordForm.confirmPassword}
              onChange={(event) =>
                setPasswordForm({
                  ...passwordForm,
                  confirmPassword: event.target.value,
                })
              }
              minLength="12"
              required
            />
          </label>
        </div>
        <p className="form-hint">
          Use at least 12 characters with uppercase and lowercase letters, a
          number, and a symbol.
        </p>
        <div className="product-form-actions">
          <button className="primary" disabled={savingPassword}>
            {savingPassword ? "Changing..." : "Change password"}
          </button>
        </div>
      </form>
    </Page>
  );
}

function Audit() {
  const { data, error } = useLoad(async () => (await api.get("/audit")).data);
  return (
    <Page title="Audit Logs">
      {error && <div className="alert error">{error}</div>}
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Time</th>
              <th>User</th>
              <th>Activity</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            {(data || []).map((x) => (
              <tr key={x._id}>
                <td>{new Date(x.createdAt).toLocaleString()}</td>
                <td>{x.user?.fullName || "Guest"}</td>
                <td>{x.activity}</td>
                <td>{x.description}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Page>
  );
}

function Notifications() {
  const { data, reload } = useLoad(
    async () => (await api.get("/notifications")).data,
  );
  const read = async (item) => {
    await api.patch(`/notifications/${item._id}/read`);
    reload();
  };
  return (
    <Page title="Notifications">
      <div className="notification-list">
        {(data || []).map((n) => (
          <button
            key={n._id}
            className={n.isRead ? "" : "unread"}
            onClick={() => read(n)}
          >
            <strong>{n.title}</strong>
            <span>{n.message}</span>
            <small>{new Date(n.createdAt).toLocaleString()}</small>
          </button>
        ))}
      </div>
    </Page>
  );
}

export default App;
