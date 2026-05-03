require('./node_modules/dotenv').config({ path: './.env' });
const mysql = require('./node_modules/mysql2/promise');
(async () => {
  const pool = mysql.createPool({
    host: process.env.DB_HOST || '127.0.0.1',
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASS || 'root',
    database: process.env.DB_NAME || 'shoppixx',
  });

  const baseSql = `SELECT p.*, b.name AS brand_name, (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) AS avg_rating, (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) AS review_count FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE 1=1 ORDER BY p.name ASC`;
  const params = [24, 0];

  try {
    console.log('TEST 1: execute with LIMIT ? OFFSET ?');
    const sql1 = `${baseSql} LIMIT ? OFFSET ?`;
    const [rows1] = await pool.execute(sql1, params);
    console.log('ROWS1 LEN', rows1.length);
  } catch (err) {
    console.error('ERR1', err && err.message ? err.message : err);
  }

  try {
    console.log('TEST 2: query with LIMIT ? OFFSET ?');
    const sql2 = `${baseSql} LIMIT ? OFFSET ?`;
    const [rows2] = await pool.query(sql2, params);
    console.log('ROWS2 LEN', rows2.length);
  } catch (err) {
    console.error('ERR2', err && err.message ? err.message : err);
  }

  try {
    console.log('TEST 3: execute with interpolated LIMIT/OFFSET');
    const sql3 = `${baseSql} LIMIT ${params[0]} OFFSET ${params[1]}`;
    const [rows3] = await pool.execute(sql3);
    console.log('ROWS3 LEN', rows3.length);
  } catch (err) {
    console.error('ERR3', err && err.message ? err.message : err);
  }

  try {
    console.log('TEST 4: query with interpolated LIMIT/OFFSET');
    const sql4 = `${baseSql} LIMIT ${params[0]} OFFSET ${params[1]}`;
    const [rows4] = await pool.query(sql4);
    console.log('ROWS4 LEN', rows4.length);
  } catch (err) {
    console.error('ERR4', err && err.message ? err.message : err);
  }

  await pool.end();
})();
