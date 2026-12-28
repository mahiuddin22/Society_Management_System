<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui-timepicker-addon/1.6.3/jquery-ui-timepicker-addon.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{asset('assets/js/flatpickr.js')}}"></script>
<script src="{{asset('assets/js/select2.min.js')}}"></script>
<script src="{{asset('assets/js/summernote-lite.min.js')}}"></script>
<script src="{{asset('assets/js/bootstrap.bundle.min.js')}}"></script>
<script src="{{asset('assets/js/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('assets/js/dataTables.bootstrap5.min.js')}}"></script>
<script src="{{asset('assets/js/dataTables.buttons.min.js')}}"></script>
<script src="{{asset('assets/js/buttons.bootstrap5.min.js')}}"></script>
<script src="{{asset('assets/js/buttons.html5.min.js')}}"></script>
<script src="{{asset('assets/js/buttons.print.min.js')}}"></script>
<script src="{{asset('assets/js/jszip.min.js')}}"></script>
<script src="{{asset('assets/js/pdfmake.min.js')}}"></script>
<script src="{{asset('assets/js/vfs_fonts.js')}}"></script>
<script src="{{asset('assets/js/bootstrap-select.min.js')}}"></script>
<script src="{{asset('assets/js/lightgallery.min.js')}}"></script>
<script src="{{asset('assets/js/lg-zoom.min.js')}}"></script>
<script src="{{asset('assets/js/lg-thumbnail.min.js')}}"></script>
<script src="{{asset('assets/js/lg-fullscreen.min.js')}}"></script>
<script src="{{asset('assets/js/lg-autoplay.min.js')}}"></script>
<script src="{{asset('assets/js/lg-share.min.js')}}"></script>
<script src="{{asset('assets/js/lg-pager.min.js')}}"></script>
<script src="{{asset('assets/js/lg-hash.min.js')}}"></script>
<script src="{{asset('assets/js/swiper-bundle.min.js')}}"></script>
<script src="{{asset('assets/js/gallery.js')}}"></script>
<script src="{{asset('assets/js/preloader.js')}}"></script>
<script src="{{asset('assets/js/swiper_slider.js')}}"></script>
<script src="{{asset('assets/js/script.js')}}"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<!-- Permission Change menu Order -->
<script>
    document.addEventListener('DOMContentLoaded', function() {

        let successPopup = document.getElementById('successPopup');
        let closeSuccessPopup = document.getElementById('closeSuccessPopup');
        let popupTimeout;

        function showSuccessPopup() {
            clearTimeout(popupTimeout);

            successPopup.style.opacity = '1';
            successPopup.style.visibility = 'visible';

            popupTimeout = setTimeout(function() {
                hideSuccessPopup();
            }, 1000);
        }

        function hideSuccessPopup() {
            successPopup.style.opacity = '0';
            successPopup.style.visibility = 'hidden';
        }

        closeSuccessPopup.addEventListener('click', function() {
            clearTimeout(popupTimeout);
            hideSuccessPopup();
        });

        let sortable = new Sortable(document.getElementById('sortable-permissions'), {
            animation: 150,
            handle: '.cursor-move',

            onEnd: function() {
                let order = [];

                document.querySelectorAll('#sortable-permissions tr').forEach((row, index) => {
                    order.push({
                        id: row.getAttribute('data-id'),
                        order_no: index + 1
                    });
                });

                fetch("{{ route('admin.permissions.reorder') }}", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "X-CSRF-TOKEN": "{{ csrf_token() }}"
                        },
                        body: JSON.stringify({
                            order: order
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showSuccessPopup();
                        }
                    });
            }
        });

    });
</script>

<!-- Summernote -->
<script>
    // Summernote Text Editor
    $(document).ready(function() {
        $("#summernote").summernote({
            height: 200,
        });
    });
</script>

<!-- Delete Sweetalert -->
<script>
    document.querySelectorAll('[id^="delete-form-"]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            Swal.fire({
                title: 'Are you sure?',
                text: 'This plot/unit and all related member data will be deleted.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>

<!-- Send Message Sweetalert -->
<script>
    document.querySelectorAll('.send-message-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            Swal.fire({
                title: 'Are you sure?',
                text: 'This will send a message to the selected members.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, send the message!',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>

<!-- Change Status Sweetalert -->
<script>
    document.querySelectorAll('[id^="change-status-"]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            Swal.fire({
                title: 'Are you sure?',
                text: 'The status will be changed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, change it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>

<!-- Datepicker -->
<script>
    $(document).ready(function() {
        $('#datepicker').datepicker({
            dateFormat: 'dd-mm-yy',
            changeMonth: true,
            changeYear: true
        });
    });
</script>
<style>
    .fg-picker-wrap { position: relative; width: 100%; }
    .fg-picker-display {
        cursor: pointer; padding-right: 28px !important;
        background-color: var(--card) !important; font-size: 12.5px;
        color: var(--ink-700); user-select: none;
    }
    .fg-picker-display.is-disabled {
        background-color: var(--paper-50) !important; cursor: not-allowed; opacity: .75;
    }
    .fg-picker-arrow {
        position: absolute; top: 50%; right: 10px; transform: translateY(-50%);
        pointer-events: none; opacity: .65; color: var(--ink-600);
    }
    .fg-picker-menu {
        display: none; position: absolute; top: calc(100% - 1px); left: 0; width: 100%;
        max-height: 185px; overflow-y: auto; background: var(--card);
        border: 1px solid var(--line); border-bottom-left-radius: var(--radius-s, 6px);
        border-bottom-right-radius: var(--radius-s, 6px);
        box-shadow: 0 4px 14px rgba(23, 56, 34, 0.10); z-index: 1075; padding: 3px 0;
        scrollbar-width: thin; scrollbar-color: var(--line-strong) transparent;
    }
    .fg-picker-opt {
        padding: 6px 11px; font-size: 12.5px; color: var(--ink-700);
        cursor: pointer; line-height: 1.4; transition: background .12s ease, color .12s ease;
    }
    .fg-picker-opt:hover { background-color: var(--forest-50); color: var(--forest-800); }
    .fg-picker-opt.active { background-color: var(--forest-100); color: var(--forest-900); font-weight: 600; }
    .pagination { margin-bottom: 0; gap: 3px; }
    .pagination .page-item .page-link {
        font-size: 12px; font-weight: 500; color: var(--ink-700);
        background-color: var(--card); border: 1px solid var(--line);
        border-radius: var(--radius-s, 6px) !important;
        padding: 4px 9px; min-width: 28px; height: 28px;
        display: inline-flex; align-items: center; justify-content: center;
        line-height: 1; transition: all 0.15s ease; box-shadow: none !important;
    }
    .pagination .page-item .page-link:hover {
        background-color: var(--forest-50); border-color: var(--forest-100); color: var(--forest-900);
    }
    .pagination .page-item.active .page-link {
        background-color: var(--forest-800) !important; border-color: var(--forest-900) !important;
        color: #ffffff !important; font-weight: 600;
    }
    .pagination .page-item.disabled .page-link {
        color: var(--ink-500); background-color: var(--paper-50); border-color: var(--line); opacity: 0.6;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('select.select, select.form-select').forEach(function(select) {
            if (select.dataset.fgEnhanced || select.hasAttribute('data-native-select') || select.multiple) {
                return;
            }
            select.dataset.fgEnhanced = '1';

            const wrap = document.createElement('div');
            wrap.className = 'fg-picker-wrap';
            select.parentNode.insertBefore(wrap, select);
            wrap.appendChild(select);

            select.style.position = 'absolute';
            select.style.opacity = '0';
            select.style.pointerEvents = 'none';
            select.style.width = '1px';
            select.style.height = '1px';
            select.tabIndex = -1;

            const display = document.createElement('input');
            display.type = 'text';
            display.readOnly = true;
            display.autocomplete = 'off';
            display.className = 'input w-100 fg-picker-display' + (select.disabled ? ' is-disabled' : '');

            const arrow = document.createElement('span');
            arrow.className = 'fg-picker-arrow';
            arrow.innerHTML = '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>';

            const menu = document.createElement('div');
            menu.className = 'fg-picker-menu';

            wrap.appendChild(display);
            wrap.appendChild(arrow);
            wrap.appendChild(menu);

            function syncFromSelect() {
                const selectedOpt = select.options[select.selectedIndex];
                display.value = selectedOpt ? selectedOpt.text.trim() : '';
                menu.querySelectorAll('.fg-picker-opt').forEach(function(optEl) {
                    optEl.classList.toggle('active', optEl.dataset.val === select.value);
                });
            }

            function buildOptions() {
                menu.innerHTML = '';
                Array.from(select.options).forEach(function(option) {
                    const item = document.createElement('div');
                    item.className = 'fg-picker-opt' + (option.value === select.value ? ' active' : '');
                    item.dataset.val = option.value;
                    item.textContent = option.text.trim();
                    item.addEventListener('click', function(e) {
                        e.stopPropagation();
                        select.value = option.value;
                        syncFromSelect();
                        menu.style.display = 'none';
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    menu.appendChild(item);
                });
                syncFromSelect();
            }

            buildOptions();

            const valueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
            if (valueDescriptor && valueDescriptor.set) {
                Object.defineProperty(select, 'value', {
                    get: function() { return valueDescriptor.get.call(this); },
                    set: function(v) {
                        valueDescriptor.set.call(this, v);
                        syncFromSelect();
                    }
                });
            }

            select.addEventListener('change', syncFromSelect);

            display.addEventListener('click', function(e) {
                if (select.disabled) return;
                e.stopPropagation();
                const isOpen = menu.style.display === 'block';
                document.querySelectorAll('.fg-picker-menu').forEach(function(m) { m.style.display = 'none'; });
                menu.style.display = isOpen ? 'none' : 'block';
            });

            document.addEventListener('click', function(e) {
                if (!wrap.contains(e.target)) {
                    menu.style.display = 'none';
                }
            });
        });
    });
</script>
@stack('scripts')