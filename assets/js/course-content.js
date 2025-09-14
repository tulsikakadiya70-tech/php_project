document.addEventListener('DOMContentLoaded', function() {
    // Initialize sortable content
    initSortable();

    // Get course_id from URL
    const urlParams = new URLSearchParams(window.location.search);
    const courseId = urlParams.get('course_id');

    // Form submissions
    document.getElementById('sectionForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = {
            course_id: courseId,
            title: this.querySelector('input[name="title"]').value,
            order: this.querySelector('input[name="order"]').value || 0
        };
        
        try {
            const response = await fetch('../../api/manage_section.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });
            
            const data = await response.json();
            if (data.success) {
                closeModal('sectionModal');
                location.reload();
            } else {
                alert(data.error || 'Failed to create section');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to create section');
        }
    });

    document.getElementById('lessonForm').addEventListener('submit', handleLessonSubmit);
});

function initSortable() {
    new Sortable(document.getElementById('course-content'), {
        animation: 150,
        onEnd: function(evt) {
            updateContentOrder(evt.oldIndex, evt.newIndex);
        }
    });
}

// Course content management functions
function addSection() {
    document.getElementById('sectionModal').style.display = 'block';
}

function addLesson() {
    document.getElementById('lessonModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function editItem(id) {
    // TODO: Implement edit functionality
    console.log('Edit item:', id);
}

function deleteItem(id) {
    // TODO: Implement delete functionality
    console.log('Delete item:', id);
}

// Form submission handlers
document.addEventListener('DOMContentLoaded', function() {
    // Section form handler
    document.getElementById('sectionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        fetch('../../api/manage_section.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.error || 'Failed to add section');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to add section');
        });
    });

    // Close modals when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    };
});