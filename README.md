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

| Role | Email | Password |
|---|---|---|
| Administrator | admin@nerfshop.test | Admin@123 |
| Staff | staff@nerfshop.test | Staff@123 |
| Customer | customer@nerfshop.test | Customer@123 |
