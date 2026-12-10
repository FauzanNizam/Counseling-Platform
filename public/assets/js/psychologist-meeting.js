
document.addEventListener('DOMContentLoaded', function () {
    const platformSelect = document.getElementById('meetingPlatform');
    const meetingInput = document.getElementById('meetingLink');

    function updateMeetingPlaceholder() {
        if (!platformSelect || !meetingInput) return;

        if (platformSelect.value === 'Zoom') {
            meetingInput.placeholder = 'https://zoom.us/j/1234567890';
        } else {
            meetingInput.placeholder = 'https://meet.google.com/xxx-xxxx-xxx';
        }
    }

    if (platformSelect && meetingInput) {
        updateMeetingPlaceholder();
        platformSelect.addEventListener('change', updateMeetingPlaceholder);
    }

    const copyButtons = document.querySelectorAll(
        '.js-copy-meeting'
    );

    copyButtons.forEach(function (button) {
        button.addEventListener('click', async function () {
            const link = button.dataset.link;

            const feedback = button
                .closest('.psy-meeting-saved')
                ?.querySelector('.psy-meeting-copy-feedback');

            if (!link) return;

            try {
                await navigator.clipboard.writeText(link);

                if (feedback) {
                    feedback.textContent = 'Link meeting berhasil disalin.';
                }

            } catch (error) {
                if (feedback) {
                    feedback.textContent =
                        'Gagal menyalin link. Silakan salin secara manual.';
                }
            }
        });
    });
});
