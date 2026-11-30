<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('submit', event => {
        const form = event.target;
        const deleteMethod = form.querySelector('input[name="_method"][value="DELETE"]');

        if (!deleteMethod || form.dataset.deleteConfirmed === 'true') {
            return;
        }

        event.preventDefault();

        Swal.fire({
            title: form.dataset.deleteTitle || 'Confirmar exclusão?',
            text: form.dataset.deleteText || 'Esta ação não pode ser desfeita.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c9151b',
            cancelButtonColor: '#6c757d',
            confirmButtonText: form.dataset.deleteConfirm || 'Sim, excluir',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            focusCancel: true,
        }).then(result => {
            if (result.isConfirmed) {
                form.dataset.deleteConfirmed = 'true';
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });
</script>
