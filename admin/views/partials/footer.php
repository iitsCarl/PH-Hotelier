</main>
<footer class="text-center col-md-9 ms-sm-auto col-lg-10 px-md-5 pb-3 text-muted">
    &copy; <a href="https://ivancarl.dev" target="_blank" rel="noopener">DevCarl</a> 2024-<?php echo date('Y'); ?> - <?php echo $adminContext->texts['ALL_RIGHTS_RESERVED']; ?>
</footer>
<?php DevCarl\Common\Core\Extensions\Hooks::dispatch('admin.footer', $adminContext); ?>
</body>
</html>