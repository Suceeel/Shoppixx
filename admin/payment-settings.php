<?php include 'includes/admin-header.php'; ?>
<?php include 'includes/admin-sidebar.php'; ?>
<div class="container-fluid py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
      <li class="breadcrumb-item active">Payment Settings</li>
    </ol>
  </nav>
  <h2 class="mb-4">Payment Settings</h2>
  <div class="card">
    <div class="card-body">
      <form id="paymentSettingsForm">
        <div class="mb-3">
          <label for="gateway" class="form-label">Payment Gateway</label>
          <select class="form-select" id="gateway" name="gateway">
            <option value="esewa">eSewa</option>
            <option value="khalti">Khalti</option>
            <option value="paypal">PayPal</option>
          </select>
        </div>
        <div class="mb-3">
          <label for="credentials" class="form-label">API Credentials</label>
          <input type="text" class="form-control" id="credentials" name="credentials" required>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="testMode" name="test_mode">
          <label class="form-check-label" for="testMode">Enable Test Mode</label>
        </div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
      </form>
    </div>
  </div>
</div>
<script src="../assets/js/admin-payment-settings.js"></script>
<?php include 'includes/footer.php'; ?> 