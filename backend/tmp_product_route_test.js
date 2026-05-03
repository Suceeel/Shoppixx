require('dotenv').config({ path: './.env' });
const { listProducts } = require('./src/controllers/productController');

const req = { query: {} };
const res = {
  status(code) {
    this._status = code;
    return this;
  },
  json(payload) {
    console.log('STATUS', this._status || 200);
    console.log('JSON', JSON.stringify(payload, null, 2));
  },
};

listProducts(req, res).catch((err) => {
  console.error('UNHANDLED', err);
});
