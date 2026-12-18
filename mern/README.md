# NerfOps MERN

This is the MERN replacement for the original PHP/MySQL application.

## Technology

- MongoDB and Mongoose
- Express.js
- React and Vite
- JSON Web Token authentication
- bcrypt password hashing

## Setup

1. Start MongoDB locally.
2. Copy `server/.env.example` to `server/.env`.
3. Install dependencies:

   ```powershell
   cd mern
   npm.cmd run install:all
   ```

4. Seed sample data:

   ```powershell
   npm.cmd run seed --prefix server
   ```

5. Start the API and client:

   ```powershell
   npm.cmd run dev
   ```

Open `http://localhost:5173`.

## Sample accounts

Set `SEED_ADMIN_PASSWORD`, `SEED_STAFF_PASSWORD`, and `SEED_CUSTOMER_PASSWORD` in `server/.env` before running `npm run seed --prefix mern`. The generated accounts use `admin@nerfshop.test`, `staff@nerfshop.test`, and `customer@nerfshop.test`; passwords are not stored in source code.

## Included modules

- Role-based login, registration and account management
- Profile settings and secure password changes
- Admin, staff and customer dashboards
- Product and category management, including an archived-products page
- Product image uploads (JPG, PNG, or WEBP up to 2 MB) with safe local storage and responsive previews
- To add a photo, sign in as an admin, click **Upload image** on a product card without a photo (or edit the product under **Products**), choose an image, then save the product.
- Category images can be added or replaced from **Categories → Edit** (or **Add category**); select a JPG, PNG, or WEBP file up to 2 MB and save.
- Customer catalog and order submission
- Order status workflow
- Routed forms for account, category, inventory, order-rejection, and verification workflows
- Inventory adjustments and adjustment history
- Customer mock-verification submissions and staff review
- Audit logs
- In-app notifications
- Reports-style dashboard metrics
