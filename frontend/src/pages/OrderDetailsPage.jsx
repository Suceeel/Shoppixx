import { useEffect, useState } from "react";
import { Link, useParams, useSearchParams } from "react-router-dom";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";

function OrderDetailsPage() {
  const { id } = useParams();
  const [searchParams] = useSearchParams();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    async function loadOrder() {
      setLoading(true);
      setError("");
      try {
        const response = await request(`/api/orders/${id}`);
        setData(response);
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    }
    loadOrder();
  }, [id]);

  if (loading) {
    return <section className="card"><p>Loading order details...</p></section>;
  }

  if (error || !data?.order) {
    return <section className="card"><p className="error">{error || "Order not found"}</p></section>;
  }

  const order = data.order;

  return (
    <section className="card">
      {searchParams.get("placed") === "1" ? (
        <div className="success-box">
          <h2>Order Placed Successfully!</h2>
          <p>Thank you for your order. Your order number is #{String(order.id).padStart(6, "0")}.</p>
        </div>
      ) : null}

      <div className="item-actions">
        <h1>Order #{String(order.id).padStart(6, "0")}</h1>
        <Link to="/orders">Back to Orders</Link>
      </div>
      <p>Status: {order.order_status}</p>
      <p>Total: NPR {Number(order.total).toFixed(2)}</p>
      <p>Payment Method: {order.payment_method}</p>
      <p>Shipping Address: {order.shipping_address}</p>
      <p>Phone: {order.phone_number}</p>
      <p>Delivery Date: {order.delivery_date}</p>
      <p>Instructions: {order.delivery_instructions || "None"}</p>

      <h2>Order Items</h2>
      <div className="cart-list">
        {data.items.map((item) => (
          <article key={item.id} className="cart-item">
            <img src={toUploadUrl(item.product_image)} alt={item.product_name} />
            <div>
              <h3>{item.product_name}</h3>
              <p>Quantity: {item.quantity}</p>
              <p>Price: NPR {Number(item.price).toFixed(2)}</p>
            </div>
            <p>NPR {(Number(item.quantity) * Number(item.price)).toFixed(2)}</p>
          </article>
        ))}
      </div>
    </section>
  );
}

export default OrderDetailsPage;
