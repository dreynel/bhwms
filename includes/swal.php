<?php
$flashes = get_flashes();
?>
<!-- SweetAlert2 Configuration & Helper Script -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const SwalToast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4500,
            timerProgressBar: true,
            background: '#ffffff',
            color: '#1e293b',
            customClass: {
                popup: 'rounded-xl border border-slate-200 shadow-lg'
            },
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });

        <?php foreach ($flashes as $flash): ?>
            SwalToast.fire({
                icon: <?= json_encode($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'warning' ? 'warning' : ($flash['type'] === 'info' ? 'info' : 'success'))) ?>,
                title: <?= json_encode(ucfirst($flash['type']) . '!') ?>,
                text: <?= json_encode($flash['message']) ?>
            });
        <?php endforeach; ?>

        // Global Event Delegation for SWAL Confirmations
        document.addEventListener('submit', function (e) {
            const form = e.target;
            const confirmMsg = form.getAttribute('data-confirm');
            
            if (confirmMsg && !form.dataset.confirmed) {
                e.preventDefault();
                
                const title = form.getAttribute('data-confirm-title') || 'Confirmation Required';
                const confirmButton = form.getAttribute('data-confirm-button') || 'Yes, Proceed';
                const icon = form.getAttribute('data-confirm-icon') || 'warning';

                Swal.fire({
                    title: title,
                    text: confirmMsg,
                    icon: icon,
                    showCancelButton: true,
                    confirmButtonColor: '#15803d',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmButton,
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    background: '#ffffff',
                    color: '#1e293b',
                    customClass: {
                        popup: 'rounded-xl border border-slate-200 shadow-xl',
                        confirmButton: 'rounded-lg font-bold px-4 py-2 text-xs',
                        cancelButton: 'rounded-lg font-bold px-4 py-2 text-xs'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                });
            }
        });
    });
</script>
