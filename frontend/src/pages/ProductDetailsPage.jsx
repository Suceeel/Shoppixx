import { useEffect, useState } from "react";
import { Link, useNavigate, useParams } from "react-router-dom";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";
import useAuth from "../hooks/useAuth";

function ProductDetailsPage() {
  const navigate = useNavigate();
  const { isAuthenticated } = useAuth();
  const { id } = useParams();
  const [data, setData] = useState(null);
  const [selectedImage, setSelectedImage] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    async function loadProduct() {
      setLoading(true);
      setError("");
      try {
        const response = await request(`/api/products/${id}`);
        setData(response);
        setSelectedImage(response.productImages?.[0] || response.product?.image);
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    }
    loadProduct();
  }, [id]);

  if (loading) {
    return <section className="card"><p>Loading product...</p></section>;
  }

  if (error || !data?.product) {
    return <section className="card"><p className="error">{error || "Product not found"}</p></section>;
  }

  const product = data.product;
  const reviews = Array.isArray(data.reviews) ? data.reviews : [];
  const relatedProducts = Array.isArray(data.relatedProducts) ? data.relatedProducts : [];
  const productImages = Array.isArray(data.productImages) && data.productImages.length
    ? data.productImages
    : [product.image];

  async function addToCart() {
    if (!isAuthenticated) {
      setError("Please login to add this product to your cart");
      return;
    }
    try {
      await request("/api/cart/add", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ product_id: product.id, quantity: 1 }),
      });
    } catch (err) {
      setError(err.message);
    }
  }

  async function toggleWishlist() {
    if (!isAuthenticated) {
      setError("Please login to use wishlist");
      return;
    }
    try {
      await request("/api/wishlist/toggle", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ product_id: product.id }),
      });
    } catch (err) {
      setError(err.message);
    }
  }

  function renderStars(rating) {
    const safeRating = Math.max(0, Math.min(5, Math.round(Number(rating) || 0)));
    return Array.from({ length: 5 }).map((_, index) => (
      <i key={`star-${index}`} className={index < safeRating ? "fas fa-star text-warning" : "far fa-star text-warning"} />
    ));
  }

  return (
    <>
      <section className="product-details py-5">
        <div className="container">
          <nav aria-label="breadcrumb" className="mb-4">
            <ol className="breadcrumb">
              <li className="breadcrumb-item"><Link to="/">Home</Link></li>
              <li className="breadcrumb-item"><Link to="/shop">Shop</Link></li>
              <li className="breadcrumb-item active" aria-current="page">{product.name}</li>
            </ol>
          </nav>

          {error ? <div className="alert alert-danger">{error}</div> : null}

          <div className="row">
            <div className="col-md-6">
              <div className="product-gallery position-relative">
                <button type="button" className="btn btn-light wishlist-btn" onClick={toggleWishlist}>
                  <i className="fas fa-heart"></i>
                </button>
                <div className="main-image mb-3">
                  <img className="img-fluid details-main-image" src={toUploadUrl(selectedImage)} alt={product.name} />
                </div>
                {productImages.length > 1 ? (
                  <div className="thumb-row">
                    {productImages.map((image) => (
                      <button key={image} type="button" onClick={() => setSelectedImage(image)}>
                        <img src={toUploadUrl(image)} alt="thumbnail" className={selectedImage === image ? "active thumbnail" : "thumbnail"} />
                      </button>
                    ))}
                  </div>
                ) : null}
              </div>
            </div>

            <div className="col-md-6">
              <h2>{product.name}</h2>
              <p className="text-muted">{product.category}</p>
              {product.brand_name ? <p className="text-muted"><i className="fas fa-copyright me-1"></i>{product.brand_name}</p> : null}

              {product.avg_rating ? (
                <div className="mb-3 d-flex align-items-center gap-2">
                  <div>{renderStars(product.avg_rating)}</div>
                  <span>{Number(product.avg_rating).toFixed(1)} ({Number(product.review_count || reviews.length)} reviews)</span>
                </div>
              ) : null}

              <div className="d-flex align-items-center mb-3">
                <h3 className="me-3 mb-0">NPR {Number(product.price).toFixed(2)}</h3>
                {product.stock > 0 ? (
                  <span className="badge bg-success">In Stock</span>
                ) : (
                  <span className="badge bg-danger">Out of Stock</span>
                )}
              </div>

              <div className="mb-4">
                <h5>Description</h5>
                <p>{product.description}</p>
              </div>

              <div className="d-flex gap-2 mb-4 flex-wrap">
                <button type="button" className="btn btn-primary" onClick={addToCart} disabled={product.stock <= 0}>
                  <i className="fas fa-shopping-cart me-2"></i>Add to Cart
                </button>
                <button
                  type="button"
                  className="btn btn-success"
                  onClick={() => navigate(`/checkout?product_id=${product.id}&quantity=1`)}
                  disabled={product.stock <= 0}
                >
                  Buy Now
                </button>
                <button type="button" className="btn btn-outline-danger" onClick={toggleWishlist}>Wishlist</button>
              </div>

              <div className="row">
                <div className="col-md-6">
                  <h6><i className="fas fa-truck me-2"></i>Free Shipping</h6>
                  <small className="text-muted">On orders over NPR 5000</small>
                </div>
                <div className="col-md-6">
                  <h6><i className="fas fa-undo me-2"></i>Easy Returns</h6>
                  <small className="text-muted">30 day return policy</small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="reviews-section py-5 bg-light">
        <div className="container">
          <h3 className="mb-4">Customer Reviews</h3>
          {reviews.length ? (
            reviews.map((review) => (
              <article key={review.id} className="review-card p-3 mb-3 bg-white">
                <div className="d-flex justify-content-between align-items-start mb-2">
                  <div>
                    <h6 className="mb-1">{`${review.first_name || ""} ${review.last_name || ""}`.trim() || "User"}</h6>
                    <div>{renderStars(review.rating)}</div>
                  </div>
                </div>
                <p className="mb-0">{review.review_text}</p>
              </article>
            ))
          ) : (
            <div className="alert alert-info">No reviews yet. Be the first to review this product!</div>
          )}
        </div>
      </section>

      <section className="related-products py-5">
        <div className="container">
          <h3 className="mb-4">You may also like</h3>
          <div className="row">
            {relatedProducts.map((item) => (
              <div className="col-md-4 mb-4" key={item.id}>
                <div className="card h-100 product-card shadow-sm">
                  <img src={toUploadUrl(item.image)} alt={item.name} className="card-img-top p-3" style={{ height: "220px", objectFit: "contain" }} />
                  <div className="card-body">
                    <h5 className="card-title">{item.name}</h5>
                    <p className="card-text">NPR {Number(item.price).toFixed(2)}</p>
                    <Link to={`/products/${item.id}`} className="btn btn-primary">View Details</Link>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>
    </>
  );
}

export default ProductDetailsPage;
