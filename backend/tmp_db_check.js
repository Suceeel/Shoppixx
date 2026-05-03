require('dotenv').config({ path: './.env' });
const mysql = require('mysql2/promise');
(async () => {
  const pool = mysql.createPool({
    host: process.env.DB_HOST || '127.0.0.1',
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASS || '',
    database: process.env.DB_NAME || 'shoppixx',
  });
  try {
    const [tables] = await pool.query('SHOW TABLES');
    console.log('tables', tables.map((r) => Object.values(r)[0]));
    const [desc] = await pool.query('DESCRIBE products');
    console.log('products columns', desc.map((r) => r.Field));
    const [brandsDesc] = await pool.query('DESCRIBE brands');
    console.log('brands columns', brandsDesc.map((r) => r.Field));
    const [reviewDesc] = await pool.query('DESCRIBE product_reviews');
    console.log('review columns', reviewDesc.map((r) => r.Field));
  } catch (e) {
    console.error(e.message);
  } finally {
    await pool.end();
  }
})();
