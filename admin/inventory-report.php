<?php include 'includes/admin-header.php'; ?>
<?php include 'includes/admin-sidebar.php'; ?>
<div class="container-fluid py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
      <li class="breadcrumb-item active">Inventory Report</li>
    </ol>
  </nav>
  <h2 class="mb-4">Inventory Report</h2>
  <div class="card">
    <div class="card-body">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Product</th>
            <th>Category</th>
            <th>Stock</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="inventoryReportTableBody">
          <!-- Inventory data will be loaded here dynamically -->
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="../assets/js/admin-inventory-report.js"></script>
<?php include 'includes/footer.php'; ?> 