import { useEffect, useMemo, useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";
import useAuth from "../hooks/useAuth";

function ShopPage() {
  const { isAuthenticated } = useAuth();
  const [searchParams, setSearchParams] = useSearchParams();
  const [products, setProducts] = useState([]);
  const [filtersMeta, setFiltersMeta] = useState({ brands: [], priceRange: {} });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  const query = useMemo(() => Object.fromEntries(searchParams.entries()), [searchParams]);

  useEffect(() => {
    async function loadData() {
      setLoading(true);
      setError("");
      try {
        const [productsRes, filtersRes] = await Promise.all([
          request(`/api/products?${new URLSearchParams(query).toString()}`),
          request("/api/products/filters"),
        ]);
        setProducts(productsRes.products || []);
        setFiltersMeta(filtersRes);
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    }

    loadData();
  }, [query]);

  function updateParam(name, value) {
    const next = new URLSearchParams(searchParams);
    if (!value) {
      next.delete(name);
    } else {
      next.set(name, value);
    }
    setSearchParams(next);
  }

  async function addToCart(productId) {
    if (!isAuthenticated) {
      setError("Please login to add items to cart");
      return;
    }
    try {
      await request("/api/cart/add", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ product_id: productId, quantity: 1 }),
      });
    } catch (err) {
      setError(err.message);
    }
  }

  async function toggleWishlist(productId) {
    if (!isAuthenticated) {
      setError("Please login to use wishlist");
      return;
    }
    try {
      await request("/api/wishlist/toggle", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ product_id: productId }),
      });
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <section className="container py-5">
      <div className="row mb-4 align-items-center">
        <div className="col-md-6">
          <h2 className="mb-0">Our Products</h2>
          {query.category ? (
            <div className="mt-2">
              <span className="text-muted">Category:</span>
              <span className="text-danger fw-semibold ms-2">{query.category}</span>
            </div>
          ) : null}
        </div>
        <div className="col-md-6">
          <div className="input-group">
            <input
              className="form-control"
              placeholder="Search products..."
              value={query.search || ""}
              onChange={(e) => updateParam("search", e.target.value)}
            />
          </div>
        </div>
      </div>

      {error ? <div className="alert alert-danger">{error}</div> : null}
      {loading ? <div className="alert alert-secondary">Loading products...</div> : null}

      <div className="row">
        <div className="col-lg-3 mb-4">
          <div className="filter-sidebar">
            <h5 className="mb-3">Filters</h5>
            <div className="mb-3">
              <h6>Brand</h6>
              <select
                className="form-select form-select-sm"
                value={query.brand_id || ""}
                onChange={(e) => updateParam("brand_id", e.target.value)}
              >
                <option value="">All Brands</option>
                {filtersMeta.brands.map((brand) => (
                  <option key={brand.id} value={brand.id}>
                    {brand.name}
                  </option>
                ))}
              </select>
            </div>

            <div className="mb-3">
              <h6>Sort By</h6>
              <select
                className="form-select form-select-sm"
                value={query.sort || "name"}
                onChange={(e) => updateParam("sort", e.target.value)}
              >
                <option value="name">Name</option>
                <option value="price">Price</option>
                <option value="created_at">Newest</option>
              </select>
            </div>

            <div className="mb-3">
              <select
                className="form-select form-select-sm"
                value={query.order || "ASC"}
                onChange={(e) => updateParam("order", e.target.value)}
              >
                <option value="ASC">Ascending</option>
                <option value="DESC">Descending</option>
              </select>
            </div>
          </div>
        </div>

        <div className="col-lg-9">
          {!loading && !products.length ? (
            <div className="alert alert-info">No products found.</div>
          ) : (
            <div className="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
              {products.map((product) => (
                <div className="col" key={product.id}>
                  <div className="card h-100 product-card shadow-sm">
                    <div className="product-image-container">
                      <img
                        src={toUploadUrl(product.image)}
                        className="card-img-top p-3"
                        alt={product.name}
                        style={{ height: "200px", objectFit: "contain" }}
                      />
                    </div>
                    <div className="card-body">
                      <h5 className="card-title mb-2">{product.name}</h5>
                      <p className="card-text text-muted small mb-2">{product.category}</p>
                      {product.brand_name ? (
                        <p className="card-text text-muted small mb-2">{product.brand_name}</p>
                      ) : null}
                      <p className="card-text fw-bold text-danger mb-3">
                        NPR {Number(product.price).toFixed(2)}
                      </p>
                      <div className="d-flex justify-content-between align-items-center">
                        <Link to={`/products/${product.id}`} className="btn btn-danger">Details</Link>
                        <div className="d-flex gap-2">
                          <button type="button" className="btn btn-outline-danger" onClick={() => addToCart(product.id)}>
                            <i className="fas fa-shopping-cart"></i>
                          </button>
                          <button type="button" className="btn btn-outline-secondary" onClick={() => toggleWishlist(product.id)}>
                            <i className="fas fa-heart"></i>
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </section>
  );
}

export default ShopPage;
