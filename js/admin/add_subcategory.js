// Function to populate edit modal
function setEditData(id, name, catId) {
    document.getElementById('editSubCatId').value = id;
    document.getElementById('editSubCatName').value = name;
    document.getElementById('editCatId').value = catId;
}

// Delete confirmation
function confirmDelete(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'delete_subcategory.php?id=' + id;
        }
    });
}