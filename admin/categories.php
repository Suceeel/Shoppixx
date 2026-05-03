<?php include 'includes/admin-header.php'; ?>
<?php include 'includes/admin-sidebar.php'; ?>
<div class="container-fluid py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
      <li class="breadcrumb-item active">Categories</li>
    </ol>
  </nav>
  <h2 class="mb-4">Manage Categories</h2>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>Categories List</span>
      <button class="btn btn-primary btn-sm" id="addCategoryBtn"><i class="fas fa-plus me-1"></i>Add Category</button>
    </div>
    <div class="card-body">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="categoriesTableBody">
          <!-- Categories will be loaded here dynamically -->
        </tbody>
      </table>
    </div>
  </div>
  <!-- Add/Edit Modal Placeholder -->
  <div id="categoryModalContainer"></div>
</div>
<script src="../assets/js/admin-categories.js"></script>
<?php include 'includes/footer.php'; ?> 