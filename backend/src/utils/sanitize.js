function sanitizeInput(value) {
  if (value === null || value === undefined) {
    return "";
  }

  return String(value).trim().replace(/[<>]/g, "");
}

module.exports = {
  sanitizeInput,
};
