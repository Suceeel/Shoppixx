const UPLOADS_BASE_URL = import.meta.env.VITE_UPLOADS_BASE_URL || "http://localhost:5000/uploads";

function toUploadUrl(imageName) {
  const name = imageName || "default-product.jpg";
  if (name.startsWith("http://") || name.startsWith("https://")) {
    return name;
  }
  return `${UPLOADS_BASE_URL}/${encodeURIComponent(name)}`;
}

export { toUploadUrl };
