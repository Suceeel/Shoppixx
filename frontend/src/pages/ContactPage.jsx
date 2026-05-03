import { useState } from "react";

function ContactPage() {
  const [form, setForm] = useState({ name: "", email: "", subject: "", message: "" });
  const [successMessage, setSuccessMessage] = useState("");
  const [errorMessage, setErrorMessage] = useState("");

  function onSubmit(event) {
    event.preventDefault();
    setSuccessMessage("");
    setErrorMessage("");

    if (!form.name.trim() || !form.email.trim() || !form.subject.trim() || !form.message.trim()) {
      setErrorMessage("Please fill in all required fields.");
      return;
    }
    const isEmailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email);
    if (!isEmailValid) {
      setErrorMessage("Please enter a valid email address.");
      return;
    }
    setSuccessMessage("Thank you for your message. We will get back to you soon!");
    setForm({ name: "", email: "", subject: "", message: "" });
  }

  return (
    <div className="container py-5">
      <div className="row">
        <div className="col-lg-8 mx-auto">
          <h1 className="text-center mb-4">Contact Us</h1>
          {successMessage ? <div className="alert alert-success mb-4">{successMessage}</div> : null}
          {errorMessage ? <div className="alert alert-danger mb-4">{errorMessage}</div> : null}

          <div className="row mb-4">
            <div className="col-md-4 mb-3">
              <div className="card h-100 shadow-sm text-center">
                <div className="card-body">
                  <i className="fas fa-envelope text-danger fa-2x mb-3"></i>
                  <h3 className="h5">Email</h3>
                  <p className="small mb-0">shoppixx@gmail.com</p>
                </div>
              </div>
            </div>
            <div className="col-md-4 mb-3">
              <div className="card h-100 shadow-sm text-center">
                <div className="card-body">
                  <i className="fas fa-phone text-danger fa-2x mb-3"></i>
                  <h3 className="h5">Phone</h3>
                  <p className="small mb-0">+977 9746292113</p>
                </div>
              </div>
            </div>
            <div className="col-md-4 mb-3">
              <div className="card h-100 shadow-sm text-center">
                <div className="card-body">
                  <i className="fas fa-map-marker-alt text-danger fa-2x mb-3"></i>
                  <h3 className="h5">Address</h3>
                  <p className="small mb-0">Mahalaxmi-2<br />Lalitpur, Nepal</p>
                </div>
              </div>
            </div>
          </div>

          <div className="card shadow-sm">
            <div className="card-body">
              <h2 className="h4 text-danger mb-3">Send us a Message</h2>
              <form onSubmit={onSubmit}>
                <div className="mb-3">
                  <label htmlFor="name" className="form-label">Name</label>
                  <input id="name" className="form-control" value={form.name} onChange={(e) => setForm((p) => ({ ...p, name: e.target.value }))} required />
                </div>
                <div className="mb-3">
                  <label htmlFor="email" className="form-label">Email</label>
                  <input id="email" type="email" className="form-control" value={form.email} onChange={(e) => setForm((p) => ({ ...p, email: e.target.value }))} required />
                </div>
                <div className="mb-3">
                  <label htmlFor="subject" className="form-label">Subject</label>
                  <input id="subject" className="form-control" value={form.subject} onChange={(e) => setForm((p) => ({ ...p, subject: e.target.value }))} required />
                </div>
                <div className="mb-3">
                  <label htmlFor="message" className="form-label">Message</label>
                  <textarea id="message" rows="5" className="form-control" value={form.message} onChange={(e) => setForm((p) => ({ ...p, message: e.target.value }))} required />
                </div>
                <button type="submit" className="btn btn-danger">Send Message</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

export default ContactPage;
