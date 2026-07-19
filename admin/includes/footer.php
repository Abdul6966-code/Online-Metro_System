  </div><!-- /content-area -->
</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Mobile sidebar toggle
document.addEventListener('DOMContentLoaded', function() {
  const toggler = document.getElementById('sidebarToggle');
  if (toggler) {
    toggler.addEventListener('click', function() {
      document.querySelector('.sidebar').classList.toggle('show');
    });
  }
});
</script>
</body>
</html>
