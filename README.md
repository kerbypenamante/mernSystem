# NerfOps MERN

A MERN implementation of the Nerf gun ordering and inventory management system.

## Stack

- MongoDB
- Express.js
- React with Vite
- Node.js

## Run

```powershell
cd mern
npm.cmd run install:all
copy server\.env.example server\.env
npm.cmd run seed --prefix server
npm.cmd run dev
```

Open `http://localhost:5173`.

## Sample accounts

Set `SEED_ADMIN_PASSWORD`, `SEED_STAFF_PASSWORD`, and `SEED_CUSTOMER_PASSWORD` in `mern/server/.env` before seeding. The generated accounts use `admin@nerfshop.test`, `staff@nerfshop.test`, and `customer@nerfshop.test`; passwords are not stored in source code.
