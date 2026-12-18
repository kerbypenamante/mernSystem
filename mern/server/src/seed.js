import 'dotenv/config';
import mongoose from 'mongoose';
import bcrypt from 'bcryptjs';
import { User, Category, Product, Order, InventoryLog, AuditLog, Verification } from './models.js';

const seedPassword = (name) => {
  const password = process.env[name];
  if (!password) {
    throw new Error(`${name} is required to seed accounts.`);
  }
  if (
    password.length < 12 ||
    !/[A-Z]/.test(password) ||
    !/[a-z]/.test(password) ||
    !/[0-9]/.test(password) ||
    !/[^A-Za-z0-9]/.test(password)
  ) {
    throw new Error(`${name} must contain 12+ characters, upper/lowercase, a number and a symbol.`);
  }
  return password;
};
const adminPassword = seedPassword('SEED_ADMIN_PASSWORD');
const staffPassword = seedPassword('SEED_STAFF_PASSWORD');
const customerPassword = seedPassword('SEED_CUSTOMER_PASSWORD');

await mongoose.connect(process.env.MONGODB_URI || 'mongodb://127.0.0.1:27017/nerfops');
await Promise.all([User.deleteMany({}), Category.deleteMany({}), Product.deleteMany({}), Order.deleteMany({}), InventoryLog.deleteMany({}), AuditLog.deleteMany({}), Verification.deleteMany({})]);

const users = await User.create([
  { role: 'admin', fullName: 'System Administrator', email: 'admin@nerfshop.test', passwordHash: await bcrypt.hash(adminPassword, 12), status: 'active' },
  { role: 'staff', fullName: 'Sam Staff', email: 'staff@nerfshop.test', passwordHash: await bcrypt.hash(staffPassword, 12), status: 'active' },
  { role: 'customer', fullName: 'Carlos Cruz', email: 'customer@nerfshop.test', passwordHash: await bcrypt.hash(customerPassword, 12), status: 'active', phone: '0917-000-0001', address: 'Quezon City, Metro Manila' },
  { role: 'customer', fullName: 'Maria Santos', email: 'maria@nerfshop.test', passwordHash: await bcrypt.hash(customerPassword, 12), status: 'active', phone: '0917-000-0002', address: 'Pasig City, Metro Manila' }
]);
const categories = await Category.create([
  { name: 'Blasters', description: 'Standard foam dart blasters' },
  { name: 'Elite Series', description: 'Nerf Elite high-performance blasters' },
  { name: 'Mega Series', description: 'Larger Mega darts and blasters' },
  { name: 'Ammo & Accessories', description: 'Darts, magazines and add-ons' }
]);
const products = await Product.create([
  { category: categories[1]._id, name: 'Elite 2.0 Commander', brand: 'Nerf', model: 'RD-6', description: 'Six-dart rotating drum blaster with tactical rails.', price: 899, quantity: 25, lowStockThreshold: 5, availability: 'available' },
  { category: categories[1]._id, name: 'Elite 2.0 Eaglepoint', brand: 'Nerf', model: 'RD-8', description: 'Eight-dart rotating drum blaster with detachable barrel.', price: 1299, quantity: 12, lowStockThreshold: 5, availability: 'available' },
  { category: categories[2]._id, name: 'Mega Centurion', brand: 'Nerf', model: 'Mega-CS', description: 'Long-range Mega blaster with bipod.', price: 2499, quantity: 4, lowStockThreshold: 5, availability: 'available' },
  { category: categories[0]._id, name: 'N-Strike Recon', brand: 'Nerf', model: 'CS-6', description: 'Classic six-dart clip blaster with flip-up sight.', price: 699, quantity: 30, lowStockThreshold: 8, availability: 'available' },
  { category: categories[0]._id, name: 'Zombie Strike Hammershot', brand: 'Nerf', model: 'ZS-HS', description: 'Pistol-style blaster with a priming handle.', price: 549, quantity: 0, lowStockThreshold: 5, availability: 'unavailable' },
  { category: categories[3]._id, name: 'Elite Dart Refill 100-pack', brand: 'Nerf', model: 'ED-100', description: 'One hundred official Elite foam darts.', price: 499, quantity: 60, lowStockThreshold: 15, availability: 'available' }
]);
await Verification.create([
  { user: users[2]._id, status: 'verified', customerNote: 'I declare I am 18 or older (mock).', reviewer: users[0]._id, reviewedAt: new Date(), remarks: 'Mock record verified.' },
  { user: users[3]._id, status: 'pending_review', customerNote: 'I declare I am 18 or older (mock).' }
]);
await Order.create([
  { orderNumber: 'NRF-DEMO-001', customer: users[2]._id, items: [{ product: products[0]._id, name: products[0].name, quantity: 1, unitPrice: 899 }, { product: products[5]._id, name: products[5].name, quantity: 2, unitPrice: 499 }], status: 'approved_for_simulation', customerNotes: 'Class demo request.', adminNotes: 'Academic workflow approval only.', reviewedBy: users[0]._id },
  { orderNumber: 'NRF-DEMO-002', customer: users[2]._id, items: [{ product: products[3]._id, name: products[3].name, quantity: 1, unitPrice: 699 }], status: 'pending', customerNotes: 'Second sample request.' },
  { orderNumber: 'NRF-DEMO-003', customer: users[3]._id, items: [{ product: products[2]._id, name: products[2].name, quantity: 1, unitPrice: 2499 }], status: 'rejected', customerNotes: 'Testing rejection flow.', rejectionReason: 'Incomplete mock verification record.', reviewedBy: users[1]._id }
]);
await InventoryLog.create(products.map((p) => ({ product: p._id, previousQuantity: 0, newQuantity: p.quantity, user: users[0]._id, reason: 'Initial stock (sample data)' })).filter((log) => log.newQuantity > 0));
await AuditLog.create([
  { user: users[0]._id, activity: 'Login', description: 'Administrator logged in.', ipAddress: '127.0.0.1' },
  { user: users[2]._id, activity: 'Order Submitted', description: 'Order NRF-DEMO-001 submitted.', ipAddress: '127.0.0.1' }
]);
console.log('Seed complete.');
await mongoose.disconnect();
