    </div><!-- /.page-body -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Confirm delete helper
document.querySelectorAll('.btn-confirm-delete').forEach(function(btn){
  btn.addEventListener('click', function(e){
    if(!confirm('Are you sure you want to delete this record? This cannot be undone.')) e.preventDefault();
  });
});
</script>
</body>
</html>
