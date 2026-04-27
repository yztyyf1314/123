            </main>
        </div>
    </div>

    <footer class="footer mt-auto py-3 bg-light">
        <div class="container-fluid text-center">
            <span class="text-muted">&copy; <?php echo date('Y'); ?> <?php echo $siteName; ?> - 后台管理系统</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 通用JavaScript功能
        $(document).ready(function() {
            // 启用所有工具提示
            $('[data-toggle="tooltip"]').tooltip();
            
            // 启用所有弹出框
            $('[data-toggle="popover"]').popover();
            
            // 自动关闭警告框
            $(".alert-dismissible").fadeTo(5000, 500).slideUp(500, function(){
                $(".alert-dismissible").alert('close');
            });
            
            // 表格行悬停效果
            $('.table-hover tr').hover(
                function() { $(this).addClass('bg-light'); },
                function() { $(this).removeClass('bg-light'); }
            );
        });
    </script>
</body>
</html>
