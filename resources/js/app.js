import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const initializeApp = () => {
    document.querySelectorAll('[data-file-upload]').forEach((upload) => {
        const input = upload.querySelector('[data-file-input]');
        const dropzone = upload;
        const fileList = upload.querySelector('[data-file-list]');
        const errorMessage = upload.querySelector('[data-file-error]');
        const maxFiles = Number(upload.dataset.maxFiles || (input.multiple ? 5 : 1));
        let selectedFiles = [...input.files];
        let dropError = '';

        const renderFiles = () => {
            const files = selectedFiles;
            fileList.replaceChildren();

            files.forEach((file, index) => {
                const listItem = document.createElement('li');
                listItem.className = 'flex items-center justify-between gap-3';

                const fileDescription = document.createElement('span');
                fileDescription.className = 'min-w-0 break-all';
                fileDescription.textContent = `${file.name} (${formatFileSize(file.size)})`;

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'shrink-0 font-semibold text-red-600 hover:text-red-700';
                removeButton.textContent = 'Hapus';
                removeButton.setAttribute('aria-label', `Hapus ${file.name}`);
                removeButton.addEventListener('click', () => {
                    const transfer = new DataTransfer();
                    selectedFiles = files.filter((_, selectedIndex) => selectedIndex !== index);

                    selectedFiles.forEach((selectedFile) => transfer.items.add(selectedFile));

                    input.files = transfer.files;
                    dropError = '';
                    renderFiles();
                });

                listItem.append(fileDescription, removeButton);
                fileList.appendChild(listItem);
            });

            const tooManyFiles = files.length > maxFiles;
            errorMessage.textContent = dropError
                || (tooManyFiles ? `Pilih maksimal ${maxFiles} file untuk sekali unggah.` : '');
            errorMessage.hidden = !errorMessage.textContent;
            input.setCustomValidity(errorMessage.textContent);
        };

        const addFiles = (droppedFiles) => {
            if (!input.multiple && droppedFiles.length > 1) {
                dropError = 'Untuk mengganti lampiran, pilih satu file saja.';
                renderFiles();
                return;
            }

            const filesToKeep = input.multiple ? selectedFiles : [];
            const existingFiles = new Set(filesToKeep.map((file) => (
                `${file.name}:${file.size}:${file.lastModified}:${file.type}`
            )));
            const transfer = new DataTransfer();

            selectedFiles = [...filesToKeep];

            droppedFiles.forEach((file) => {
                const key = `${file.name}:${file.size}:${file.lastModified}:${file.type}`;

                if (!existingFiles.has(key)) {
                    selectedFiles.push(file);
                    existingFiles.add(key);
                }
            });

            selectedFiles.forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
            dropError = '';
            renderFiles();
        };

        const formatFileSize = (size) => {
            if (size < 1024) {
                return `${size} B`;
            }

            if (size < 1024 * 1024) {
                return `${(size / 1024).toFixed(1)} KB`;
            }

            return `${(size / (1024 * 1024)).toFixed(1)} MB`;
        };

        input.addEventListener('change', () => {
            addFiles([...input.files]);
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('rounded-lg', 'bg-red-50', 'ring-2', 'ring-red-300');
            });
        });

        dropzone.addEventListener('dragleave', (event) => {
            event.preventDefault();

            if (!dropzone.contains(event.relatedTarget)) {
                dropzone.classList.remove('bg-red-50', 'ring-2', 'ring-red-300');
            }
        });

        dropzone.addEventListener('drop', (event) => {
            event.preventDefault();
            dropzone.classList.remove('bg-red-50', 'ring-2', 'ring-red-300');
            addFiles([...event.dataTransfer.files]);
        });

        renderFiles();
    });

    document.querySelectorAll('[data-project-workflow]').forEach((workflowForm) => {
        const workflowOptions = workflowForm.querySelectorAll('input[name="workflow_type"]');
        const customStages = workflowForm.querySelector('[data-custom-stages]');
        const stagesList = workflowForm.querySelector('[data-workflow-stages]');
        const addStageButton = workflowForm.querySelector('[data-add-stage]');

        const updateStageRows = () => {
            const stageRows = [...stagesList.querySelectorAll('[data-stage-row]')];

            stageRows.forEach((stageRow, index) => {
                stageRow.querySelector('[data-stage-number]').textContent = index + 1;
                stageRow.querySelector('input').name = `stages[${index}]`;
                stageRow.querySelector('[data-remove-stage]').hidden = stageRows.length <= 1;
            });
        };

        const updateWorkflowType = () => {
            const isCustomWorkflow = workflowForm.querySelector(
                'input[name="workflow_type"]:checked',
            ).value === 'custom';

            customStages.hidden = !isCustomWorkflow;
            addStageButton.disabled = !isCustomWorkflow;
            stagesList.querySelectorAll('input[name^="stages["]').forEach((stageInput) => {
                stageInput.disabled = !isCustomWorkflow;
            });
        };

        workflowOptions.forEach((option) => {
            option.addEventListener('change', updateWorkflowType);
        });

        addStageButton.addEventListener('click', () => {
            const stageRow = document.createElement('div');
            stageRow.dataset.stageRow = '';
            stageRow.className = 'flex items-center gap-3';

            const stageNumber = document.createElement('div');
            stageNumber.dataset.stageNumber = '';
            stageNumber.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-sm font-semibold text-slate-500';

            const stageInput = document.createElement('input');
            stageInput.type = 'text';
            stageInput.placeholder = 'Nama tahap';
            stageInput.className = 'w-full rounded-xl border-slate-300 focus:border-red-500 focus:ring-red-500';

            const removeStageButton = document.createElement('button');
            removeStageButton.type = 'button';
            removeStageButton.dataset.removeStage = '';
            removeStageButton.className = 'rounded-xl border border-red-200 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50';
            removeStageButton.textContent = 'Hapus';
            removeStageButton.addEventListener('click', () => {
                stageRow.remove();
                updateStageRows();
            });

            stageRow.append(stageNumber, stageInput, removeStageButton);
            stagesList.appendChild(stageRow);
            updateStageRows();
            stageInput.focus();
        });

        stagesList.querySelectorAll('[data-remove-stage]').forEach((button) => {
            button.addEventListener('click', () => {
                button.closest('[data-stage-row]').remove();
                updateStageRows();
            });
        });

        updateWorkflowType();
    });

    document.querySelectorAll('[data-project-members-open]').forEach((button) => {
        const dialog = button
            .closest('section')
            .querySelector('[data-project-members-dialog]');

        button.addEventListener('click', () => dialog.showModal());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    document.querySelectorAll('[data-revision-items-form]').forEach((form) => {
        const itemsList = form.querySelector('[data-revision-items-list]');
        const addButton = form.querySelector('[data-add-revision-item]');

        const updateItems = () => {
            const items = [...itemsList.querySelectorAll('[data-revision-item]')];

            items.forEach((item, index) => {
                item.querySelector('[data-revision-number]').textContent = index + 1;
                const titleInput = item.querySelector('[data-revision-title]');
                const noteInput = item.querySelector('[data-revision-note]');
                titleInput.id = `revision-title-${index}`;
                titleInput.name = `revision_items[${index}][title]`;
                titleInput.previousElementSibling.htmlFor = titleInput.id;
                noteInput.id = `revision-note-${index}`;
                noteInput.name = `revision_items[${index}][note]`;
                noteInput.previousElementSibling.htmlFor = noteInput.id;
                item.querySelector('[data-remove-revision-item]').hidden = items.length <= 1;
            });

            addButton.disabled = items.length >= 10;
        };

        const attachRemoveHandler = (button) => {
            button.addEventListener('click', () => {
                button.closest('[data-revision-item]').remove();
                updateItems();
            });
        };

        const addItem = () => {
            if (itemsList.querySelectorAll('[data-revision-item]').length >= 10) {
                return;
            }

            const index = itemsList.querySelectorAll('[data-revision-item]').length;
            const item = document.createElement('div');
            item.dataset.revisionItem = '';
            item.className = 'flex items-start gap-2';

            const number = document.createElement('span');
            number.dataset.revisionNumber = '';
            number.className = 'mt-2 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-semibold text-slate-500';

            const fieldsWrapper = document.createElement('div');
            fieldsWrapper.className = 'grid min-w-0 flex-1 gap-2 md:grid-cols-2';

            const titleWrapper = document.createElement('div');
            const titleLabel = document.createElement('label');
            titleLabel.className = 'sr-only';
            titleLabel.htmlFor = `revision-title-${index}`;
            titleLabel.textContent = `Judul item revisi ${index + 1}`;

            const titleInput = document.createElement('input');
            titleInput.dataset.revisionTitle = '';
            titleInput.id = titleLabel.htmlFor;
            titleInput.name = `revision_items[${index}][title]`;
            titleInput.type = 'text';
            titleInput.maxLength = 255;
            titleInput.required = true;
            titleInput.placeholder = 'Judul item revisi';
            titleInput.className = 'block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600';
            titleWrapper.append(titleLabel, titleInput);

            const noteWrapper = document.createElement('div');
            const noteLabel = document.createElement('label');
            noteLabel.className = 'sr-only';
            noteLabel.htmlFor = `revision-note-${index}`;
            noteLabel.textContent = `Catatan item revisi ${index + 1}`;

            const noteInput = document.createElement('textarea');
            noteInput.dataset.revisionNote = '';
            noteInput.id = noteLabel.htmlFor;
            noteInput.name = `revision_items[${index}][note]`;
            noteInput.rows = 2;
            noteInput.maxLength = 5000;
            noteInput.required = true;
            noteInput.placeholder = 'Catatan revisi yang perlu dikerjakan';
            noteInput.className = 'block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600';
            noteWrapper.append(noteLabel, noteInput);

            fieldsWrapper.append(titleWrapper, noteWrapper);

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.dataset.removeRevisionItem = '';
            removeButton.setAttribute('aria-label', 'Hapus item revisi');
            removeButton.className = 'rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50';
            removeButton.textContent = 'Hapus';
            attachRemoveHandler(removeButton);

            item.append(number, fieldsWrapper, removeButton);
            itemsList.appendChild(item);
            updateItems();
            titleInput.focus();
        };

        itemsList.querySelectorAll('[data-remove-revision-item]').forEach(attachRemoveHandler);
        addButton.addEventListener('click', addItem);

        updateItems();
    });

    const profileDialog = document.querySelector('[data-user-profile-dialog]');

    if (profileDialog) {
        const profileName = profileDialog.querySelector('[data-profile-name]');
        const profileUsername = profileDialog.querySelector('[data-profile-username]');
        const profileDepartment = profileDialog.querySelector('[data-profile-department]');
        const profileSkills = profileDialog.querySelector('[data-profile-skills]');
        const profilePhoto = profileDialog.querySelector('[data-profile-photo]');
        const profileAvatar = profileDialog.querySelector('[data-profile-avatar]');

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-user-profile-open]');

            if (!trigger) {
                return;
            }

            profileName.textContent = trigger.dataset.profileName;
            profileUsername.textContent = trigger.dataset.profileUsername
                ? `@${trigger.dataset.profileUsername}`
                : 'Username belum diisi';
            profileDepartment.textContent = trigger.dataset.profileDepartment || 'Belum diisi';
            profileSkills.textContent = trigger.dataset.profileSkills || 'Belum diisi';
            profileAvatar.textContent = trigger.dataset.profileName.charAt(0).toUpperCase();

            if (trigger.dataset.profilePhoto) {
                profilePhoto.src = trigger.dataset.profilePhoto;
                profilePhoto.hidden = false;
                profileAvatar.hidden = true;
            } else {
                profilePhoto.removeAttribute('src');
                profilePhoto.hidden = true;
                profileAvatar.hidden = false;
            }

            profileDialog.showModal();
        });

        profilePhoto.addEventListener('error', () => {
            profilePhoto.hidden = true;
            profileAvatar.hidden = false;
        });

        profileDialog.addEventListener('click', (event) => {
            if (event.target === profileDialog) {
                profileDialog.close();
            }
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeApp, { once: true });
} else {
    initializeApp();
}
