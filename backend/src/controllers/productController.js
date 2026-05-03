const { pool } = require("../db");
const { sanitizeInput } = require("../utils/sanitize");

const allowedSortFields = new Set(["name", "price", "created_at"]);
const allowedSortOrders = new Set(["ASC", "DESC"]);

function mapProductImage(image) {
  if (!image) {
    return "default-product.jpg";
  }
  return image;
}

async function listProducts(req, res) {
  try {
    const category = sanitizeInput(req.query.category || "");
    const search = sanitizeInput(req.query.search || "");
    const minPrice = Number(req.query.min_price || 0);
    const maxPrice = Number(req.query.max_price || 0);
    const brandId = Number(req.query.brand_id || 0);
    const rawLimit = Number(req.query.limit || 24);
    const limit = Number.isFinite(rawLimit) ? Math.min(Math.max(rawLimit, 1), 100) : 24;
    const page = Number.isFinite(Number(req.query.page)) ? Math.max(Number(req.query.page), 1) : 1;
    const offset = (page - 1) * limit;
    const sort = allowedSortFields.has(req.query.sort) ? req.query.sort : "name";
    const order = allowedSortOrders.has(String(req.query.order || "").toUpperCase())
      ? String(req.query.order).toUpperCase()
      : "ASC";

    let sql = `
      SELECT p.*, b.name AS brand_name,
      (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) AS avg_rating,
      (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) AS review_count
      FROM products p
      LEFT JOIN brands b ON p.brand_id = b.id
      WHERE 1=1
    `;
    const params = [];

    if (category) {
      sql += " AND p.category = ?";
      params.push(category);
    }
    if (search) {
      sql += " AND (p.name LIKE ? OR p.description LIKE ?)";
      params.push(`%${search}%`, `%${search}%`);
    }
    if (minPrice > 0) {
      sql += " AND p.price >= ?";
      params.push(minPrice);
    }
    if (maxPrice > 0) {
      sql += " AND p.price <= ?";
      params.push(maxPrice);
    }
    if (brandId > 0) {
      sql += " AND p.brand_id = ?";
      params.push(brandId);
    }

    sql += ` ORDER BY p.${sort} ${order}`;
    sql += ` LIMIT ${limit} OFFSET ${offset}`;

    const [products] = await pool.query(sql, params);
    return res.json({
      page,
      limit,
      products: products.map((product) => ({
        ...product,
        image: mapProductImage(product.image),
      })),
    });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getFilters(req, res) {
  try {
    const [brands] = await pool.execute(
      "SELECT id, name FROM brands WHERE is_active = 1 ORDER BY name ASC"
    );
    const [priceRangeRows] = await pool.execute(
      "SELECT MIN(price) AS min_price, MAX(price) AS max_price FROM products"
    );
    return res.json({
      brands,
      priceRange: priceRangeRows[0] || { min_price: 0, max_price: 0 },
    });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getProductDetails(req, res) {
  try {
    const productId = Number(req.params.id);
    if (!productId) {
      return res.status(400).json({ message: "Invalid product ID" });
    }

    const [rows] = await pool.execute(
      `
      SELECT p.*, b.name AS brand_name,
      (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) AS avg_rating,
      (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) AS review_count
      FROM products p
      LEFT JOIN brands b ON p.brand_id = b.id
      WHERE p.id = ?
      LIMIT 1
      `,
      [productId]
    );
    if (!rows.length) {
      return res.status(404).json({ message: "Product not found" });
    }

    const product = rows[0];

    const [imageRows] = await pool.execute(
      "SELECT image_path FROM product_images WHERE product_id = ?",
      [productId]
    );
    const productImages = imageRows.length
      ? imageRows.map((item) => item.image_path)
      : [mapProductImage(product.image)];

    const [reviewRows] = await pool.execute(
      `
      SELECT r.*, u.first_name, u.last_name
      FROM product_reviews r
      JOIN users u ON r.user_id = u.id
      WHERE r.product_id = ? AND r.is_approved = 1
      ORDER BY r.created_at DESC
      `,
      [productId]
    );

    const [relatedRows] = await pool.execute(
      `
      SELECT id, name, price, image
      FROM products
      WHERE category = ? AND id != ?
      ORDER BY created_at DESC
      LIMIT 3
      `,
      [product.category, productId]
    );

    return res.json({
      product: { ...product, image: mapProductImage(product.image) },
      productImages,
      reviews: reviewRows,
      relatedProducts: relatedRows.map((item) => ({
        ...item,
        image: mapProductImage(item.image),
      })),
    });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getHomeCollections(_req, res) {
  try {
    const [featured] = await pool.execute(
      "SELECT * FROM products ORDER BY created_at DESC LIMIT 6"
    );

    async function byCategory(name) {
      const [rows] = await pool.execute(
        "SELECT * FROM products WHERE category = ? ORDER BY created_at DESC LIMIT 3",
        [name]
      );
      return rows.map((item) => ({ ...item, image: mapProductImage(item.image) }));
    }

    return res.json({
      featuredProducts: featured.map((item) => ({ ...item, image: mapProductImage(item.image) })),
      smartphones: await byCategory("Smartphones"),
      watches: await byCategory("Watches"),
      gamingAccessories: await byCategory("Gaming Accessories"),
    });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

module.exports = {
  listProducts,
  getFilters,
  getProductDetails,
  getHomeCollections,
};
