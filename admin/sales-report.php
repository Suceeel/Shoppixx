<?php include 'includes/admin-header.php'; ?>
<?php include 'includes/admin-sidebar.php'; ?>
<div class="container-fluid py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
      <li class="breadcrumb-item active">Sales Report</li>
    </ol>
  </nav>
  <h2 class="mb-4">Sales Report</h2>
  <div class="card mb-4">
    <div class="card-header">
      <form class="row g-2 align-items-center">
        <div class="col-auto">
          <label for="fromDate" class="col-form-label">From</label>
        </div>
        <div class="col-auto">
          <input type="date" class="form-control" id="fromDate">
        </div>
        <div class="col-auto">
          <label for="toDate" class="col-form-label">To</label>
        </div>
        <div class="col-auto">
          <input type="date" class="form-control" id="toDate">
        </div>
        <div class="col-auto">
          <button type="button" class="btn btn-primary" id="filterSalesBtn">Filter</button>
        </div>
      </form>
    </div>
    <div class="card-body">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="salesReportTableBody">
          <!-- Sales data will be loaded here dynamically -->
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="../assets/js/admin-sales-report.js"></script>
<?php include 'includes/footer.php'; ?> 