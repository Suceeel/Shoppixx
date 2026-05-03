const dotenv = require("dotenv");
dotenv.config();

const app = require("./app");

const PORT = Number(process.env.PORT) || 5000;

app.listen(PORT, () => {
  console.log(`Shoppixx backend running on http://localhost:${PORT}`);
});
