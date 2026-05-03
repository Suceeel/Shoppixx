<?php include 'includes/admin-header.php'; ?>
<?php include 'includes/admin-sidebar.php'; ?>
<div class="container-fluid py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
      <li class="breadcrumb-item active">Site Settings</li>
    </ol>
  </nav>
  <h2 class="mb-4">Site Settings</h2>
  <div class="card">
    <div class="card-body">
      <form id="siteSettingsForm" enctype="multipart/form-data">
        <div class="mb-3">
          <label for="siteName" class="form-label">Site Name</label>
          <input type="text" class="form-control" id="siteName" name="site_name" required>
        </div>
        <div class="mb-3">
          <label for="siteLogo" class="form-label">Site Logo</label>
          <input type="file" class="form-control" id="siteLogo" name="site_logo">
        </div>
        <div class="mb-3">
          <label for="contactEmail" class="form-label">Contact Email</label>
          <input type="email" class="form-control" id="contactEmail" name="contact_email" required>
        </div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
      </form>
    </div>
  </div>
</div>
<script src="../assets/js/admin-site-settings.js"></script>
<?php include 'includes/footer.php'; ?> 