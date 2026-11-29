(function () {
  if (typeof window.Nova === 'undefined' || typeof window.Vue === 'undefined') {
    return;
  }

  const { h, resolveComponent } = window.Vue;
  const STYLE_ID = 'manuscript-files-nova-styles';

  function ensureStyles() {
    if (document.getElementById(STYLE_ID)) return;
    const style = document.createElement('style');
    style.id = STYLE_ID;
    style.textContent = `
      .mf-wrapper { display: flex; flex-direction: column; gap: 12px; width: 100%; }
      .mf-dropzone {
        border: 2px dashed rgba(14, 165, 233, 0.55);
        border-radius: 10px;
        padding: 18px 16px;
        text-align: center;
        background: rgba(14, 165, 233, 0.05);
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
      }
      .mf-dropzone.is-drag {
        border-color: #0284c7;
        background: rgba(14, 165, 233, 0.12);
      }
      .mf-dropzone-title { font-size: 13px; font-weight: 700; color: #0369a1; margin-bottom: 4px; }
      .dark .mf-dropzone-title { color: #38bdf8; }
      .mf-dropzone-sub { font-size: 12px; color: #64748b; }
      .mf-list { display: flex; flex-direction: column; gap: 10px; }
      .mf-card {
        display: flex;
        flex-wrap: nowrap;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid rgba(148, 163, 184, 0.35);
        border-radius: 10px;
        background: rgba(248, 250, 252, 0.75);
      }
      .dark .mf-card {
        background: rgba(30, 41, 59, 0.55);
        border-color: rgba(148, 163, 184, 0.22);
      }
      .mf-thumb {
        width: 74px;
        min-width: 74px;
        height: 62px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid rgba(148, 163, 184, 0.35);
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        color: #475569;
      }
      .dark .mf-thumb { background: #0f172a; color: #cbd5e1; }
      .mf-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
      .mf-body { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; gap: 8px; }
      .mf-topbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
      .mf-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-width: 0; }
      .mf-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: rgba(14, 165, 233, 0.14);
        color: #0284c7;
      }
      .mf-badge-ok { background: rgba(16, 185, 129, 0.15); color: #059669; }
      .mf-badge-warn { background: rgba(245, 158, 11, 0.16); color: #d97706; }
      .mf-badge-err { background: rgba(239, 68, 68, 0.14); color: #dc2626; }
      .mf-filename {
        font-size: 12px;
        font-weight: 600;
        color: #1e293b;
        max-width: 280px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
      }
      .dark .mf-filename { color: #e2e8f0; }
      .mf-size { font-size: 11px; color: #64748b; }
      .mf-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
      .mf-btn-sm {
        padding: 4px 9px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.4);
        background: #ffffff;
        color: #334155;
        cursor: pointer;
      }
      .mf-btn-sm:disabled { opacity: 0.4; cursor: not-allowed; }
      .dark .mf-btn-sm { background: #1e293b; color: #e2e8f0; }
      .mf-btn-danger {
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 6px;
        border: 1px solid rgba(239, 68, 68, 0.45);
        background: rgba(239, 68, 68, 0.1);
        color: #dc2626;
        cursor: pointer;
      }
      .mf-input {
        width: 100%;
        padding: 7px 10px;
        border-radius: 7px;
        border: 1px solid rgba(148, 163, 184, 0.45);
        background: #ffffff;
        color: #0f172a;
        font-size: 12.5px;
      }
      .dark .mf-input { background: #0f172a; color: #f8fafc; border-color: rgba(148, 163, 184, 0.3); }
      .mf-progress-track {
        width: 100%;
        height: 7px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.25);
        overflow: hidden;
      }
      .mf-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #0ea5e9, #10b981);
        transition: width 0.15s ease;
      }
      .mf-pub-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #475569;
        cursor: pointer;
      }
      .dark .mf-pub-label { color: #cbd5e1; }
      .mf-error { font-size: 12px; color: #dc2626; font-weight: 600; }
      .mf-detail-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; }
      .mf-detail-card {
        border: 1px solid rgba(148, 163, 184, 0.35);
        border-radius: 8px;
        padding: 10px;
        background: rgba(248, 250, 252, 0.7);
      }
      .dark .mf-detail-card { background: rgba(30, 41, 59, 0.55); }
    `;
    document.head.appendChild(style);
  }

  function formatBytes(bytes) {
    if (!bytes || bytes <= 0) return '—';
    if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2) + ' GB';
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return bytes + ' B';
  }

  function generateUuid() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
      return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      const r = (Math.random() * 16) | 0;
      const v = c === 'x' ? r : (r & 0x3) | 0x8;
      return v.toString(16);
    });
  }

  function typeLabel(type, ext) {
    if (type === 'pdf' || ext === 'pdf') return 'PDF';
    if (type === 'image' || ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'].includes(ext)) return 'تصویر';
    if (type === 'document' || ['doc', 'docx'].includes(ext)) return 'Word';
    return ext ? ext.toUpperCase() : 'فایل';
  }

  const FormManuscriptFiles = {
    props: ['resourceName', 'resourceId', 'field', 'errors'],
    data() {
      return {
        items: [],
        deletedIds: [],
        isDragging: false,
      };
    },
    mounted() {
      ensureStyles();
      const initial = Array.isArray(this.field.value) ? this.field.value : [];
      this.items = initial.map((row) => ({
        uid: generateUuid(),
        id: row.id || null,
        title: row.title || '',
        original_name: row.original_name || '',
        file_type: row.file_type || '',
        extension: row.extension || '',
        human_size: row.human_size || '',
        thumbnail_url: row.thumbnail_url || null,
        preview_url: null,
        published: row.published !== false,
        staged_token: '',
        raw_file: null,
        status: 'saved', // saved | uploading | ready | error
        progress: 100,
        error: '',
      }));

      this.field.fill = (formData) => {
        let submitIndex = 0;

        this.items.forEach((item) => {
          if (!item.id && !item.staged_token) {
            return;
          }

          if (item.id) {
            formData.append(`manuscript_files[${submitIndex}][id]`, String(item.id));
          }
          formData.append(`manuscript_files[${submitIndex}][title]`, item.title || '');
          formData.append(`manuscript_files[${submitIndex}][sort_order]`, String(submitIndex));
          formData.append(`manuscript_files[${submitIndex}][published]`, item.published ? '1' : '0');

          if (item.staged_token) {
            formData.append(`manuscript_files[${submitIndex}][staged_token]`, item.staged_token);
            formData.append(`manuscript_files[${submitIndex}][original_name]`, item.original_name || '');
          }

          submitIndex += 1;
        });

        this.deletedIds.forEach((id, idx) => {
          formData.append(`deleted_manuscript_file_ids[${idx}]`, String(id));
        });
      };
    },
    beforeUnmount() {
      this.items.forEach((item) => {
        if (item.preview_url) {
          URL.revokeObjectURL(item.preview_url);
        }
      });
    },
    methods: {
      openPicker() {
        if (this.$refs.fileInput) {
          this.$refs.fileInput.click();
        }
      },
      onFilesSelected(event) {
        const files = Array.from(event.target.files || []);
        event.target.value = '';
        this.enqueueFiles(files);
      },
      onDrop(event) {
        this.isDragging = false;
        const files = Array.from((event.dataTransfer && event.dataTransfer.files) || []);
        this.enqueueFiles(files);
      },
      enqueueFiles(files) {
        const allowed = Array.isArray(this.field.acceptedExtensions)
          ? this.field.acceptedExtensions
          : ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'doc', 'docx'];
        const maxBytes = Number(this.field.maxFileSizeBytes || 524288000);

        files.forEach((file) => {
          const ext = (file.name.split('.').pop() || '').toLowerCase();
          const isImage = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'].includes(ext);

          const item = {
            uid: generateUuid(),
            id: null,
            title: '',
            original_name: file.name,
            file_type: ext === 'pdf' ? 'pdf' : isImage ? 'image' : 'document',
            extension: ext,
            human_size: formatBytes(file.size),
            thumbnail_url: null,
            preview_url: isImage ? URL.createObjectURL(file) : null,
            published: true,
            staged_token: '',
            raw_file: file,
            status: 'uploading',
            progress: 0,
            error: '',
          };

          if (!ext || !allowed.includes(ext)) {
            item.status = 'error';
            item.error = 'فرمت فایل مجاز نیست. فقط PDF، تصاویر و Word پشتیبانی می‌شوند (فایل‌های ZIP مجاز نیستند).';
            this.items.push(item);
            return;
          }

          if (file.size <= 0) {
            item.status = 'error';
            item.error = 'فایل انتخاب‌شده خالی است.';
            this.items.push(item);
            return;
          }

          if (file.size > maxBytes) {
            item.status = 'error';
            item.error = `حجم فایل بیش از سقف مجاز (${formatBytes(maxBytes)}) است.`;
            this.items.push(item);
            return;
          }

          this.items.push(item);
          const reactiveItem = this.items[this.items.length - 1];
          this.uploadFileInChunks(reactiveItem);
        });
      },
      async uploadFileInChunks(item) {
        const file = item.raw_file;
        if (!file) return;

        item.status = 'uploading';
        item.progress = 0;
        item.error = '';

        const chunkSize = Number(this.field.chunkSizeBytes || 1572864);
        const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
        const uploadId = generateUuid();

        try {
          for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex += 1) {
            const start = chunkIndex * chunkSize;
            const end = Math.min(file.size, start + chunkSize);
            const slice = file.slice(start, end);

            const chunkForm = new FormData();
            chunkForm.append('upload_id', uploadId);
            chunkForm.append('chunk_index', String(chunkIndex));
            chunkForm.append('chunk', slice, `${file.name}.part`);

            await window.Nova.request().post(this.field.chunkUrl, chunkForm);
            item.progress = Math.min(95, Math.round(((chunkIndex + 1) / totalChunks) * 95));
          }

          const completeRes = await window.Nova.request().post(this.field.completeUrl, {
            upload_id: uploadId,
            total_chunks: totalChunks,
            filename: file.name,
          });

          const staged = completeRes && completeRes.data && completeRes.data.file;
          if (!staged || !staged.staged_token) {
            throw new Error('پاسخ نامعتبر از سرور دریافت شد.');
          }

          item.staged_token = staged.staged_token;
          item.original_name = staged.original_name || file.name;
          item.file_type = staged.file_type || item.file_type;
          item.extension = staged.extension || item.extension;
          item.human_size = formatBytes(staged.file_size || file.size);
          item.progress = 100;
          item.status = 'ready';
        } catch (err) {
          item.status = 'error';
          const resp = err && err.response && err.response.data;
          if (resp && resp.errors) {
            const firstKey = Object.keys(resp.errors)[0];
            item.error = (firstKey && resp.errors[firstKey][0]) || 'خطا در آپلود تکه‌ای فایل.';
          } else if (resp && resp.message) {
            item.error = resp.message;
          } else {
            item.error = 'خطا در ارتباط با سرور هنگام آپلود تکه‌ای فایل.';
          }
        }
      },
      removeRow(index) {
        const item = this.items[index];
        if (!item) return;

        if (item.preview_url) {
          URL.revokeObjectURL(item.preview_url);
        }
        if (item.id && !this.deletedIds.includes(item.id)) {
          this.deletedIds.push(item.id);
        }
        this.items.splice(index, 1);
      },
      moveRow(index, delta) {
        const target = index + delta;
        if (target < 0 || target >= this.items.length) return;
        const copy = this.items.slice();
        const moved = copy.splice(index, 1)[0];
        copy.splice(target, 0, moved);
        this.items = copy;
      },
    },
    render() {
      const DefaultField = resolveComponent('DefaultField');
      const acceptAttr = '.' + (Array.isArray(this.field.acceptedExtensions)
        ? this.field.acceptedExtensions
        : ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'doc', 'docx']
      ).join(',.');

      const hasUploading = this.items.some((item) => item.status === 'uploading');

      const cards = this.items.map((item, index) => {
        const thumbSrc = item.preview_url || item.thumbnail_url;
        const statusBadge =
          item.status === 'uploading'
            ? h('span', { class: 'mf-badge mf-badge-warn' }, `در حال آپلود ${item.progress}%`)
            : item.status === 'ready'
              ? h('span', { class: 'mf-badge mf-badge-ok' }, 'آپلود تکمیل شد (آماده ذخیره)')
              : item.status === 'error'
                ? h('span', { class: 'mf-badge mf-badge-err' }, 'خطا در آپلود')
                : h('span', { class: 'mf-badge mf-badge-ok' }, 'ثبت‌شده');

        return h('div', { key: item.uid, class: 'mf-card' }, [
          h('div', { class: 'mf-thumb' }, [
            thumbSrc
              ? h('img', { src: thumbSrc, alt: item.original_name || '' })
              : h('span', null, typeLabel(item.file_type, item.extension)),
          ]),
          h('div', { class: 'mf-body' }, [
            h('div', { class: 'mf-topbar' }, [
              h('div', { class: 'mf-meta' }, [
                h('span', { class: 'mf-badge' }, `#${index + 1} · ${typeLabel(item.file_type, item.extension)}`),
                statusBadge,
                h('span', { class: 'mf-filename', title: item.original_name }, item.original_name),
                h('span', { class: 'mf-size' }, item.human_size),
              ]),
              h('div', { class: 'mf-actions' }, [
                item.status === 'error' && item.raw_file
                  ? h(
                      'button',
                      {
                        type: 'button',
                        class: 'mf-btn-sm',
                        onClick: () => this.uploadFileInChunks(item),
                      },
                      'تلاش مجدد'
                    )
                  : null,
                h(
                  'button',
                  {
                    type: 'button',
                    class: 'mf-btn-sm',
                    disabled: index === 0,
                    onClick: () => this.moveRow(index, -1),
                    title: 'انتقال به بالا',
                  },
                  '▲'
                ),
                h(
                  'button',
                  {
                    type: 'button',
                    class: 'mf-btn-sm',
                    disabled: index === this.items.length - 1,
                    onClick: () => this.moveRow(index, 1),
                    title: 'انتقال به پایین',
                  },
                  '▼'
                ),
                h(
                  'button',
                  {
                    type: 'button',
                    class: 'mf-btn-danger',
                    onClick: () => this.removeRow(index),
                  },
                  'حذف'
                ),
              ]),
            ]),
            item.status === 'uploading'
              ? h('div', { class: 'mf-progress-track' }, [
                  h('div', { class: 'mf-progress-bar', style: { width: `${item.progress}%` } }),
                ])
              : null,
            h('input', {
              type: 'text',
              value: item.title,
              placeholder: 'عنوان یا توضیح فایل / شماره صفحه (اختیاری)...',
              class: 'mf-input',
              onInput: (e) => {
                item.title = e.target.value;
              },
            }),
            h('label', { class: 'mf-pub-label' }, [
              h('input', {
                type: 'checkbox',
                checked: item.published,
                onChange: (e) => {
                  item.published = Boolean(e.target.checked);
                },
              }),
              h('span', null, 'منتشر شده برای عموم'),
            ]),
            item.error ? h('div', { class: 'mf-error' }, item.error) : null,
          ]),
        ]);
      });

      return h(
        DefaultField,
        {
          field: this.field,
          errors: this.errors,
          showHelpText: this.showHelpText,
          fullWidthContent: true,
        },
        {
          field: () =>
            h('div', { class: 'mf-wrapper' }, [
              h('input', {
                ref: 'fileInput',
                type: 'file',
                multiple: true,
                accept: acceptAttr,
                style: { display: 'none' },
                onChange: (e) => this.onFilesSelected(e),
              }),
              h(
                'div',
                {
                  class: ['mf-dropzone', this.isDragging ? 'is-drag' : ''],
                  onClick: () => this.openPicker(),
                  onDragover: (e) => {
                    e.preventDefault();
                    this.isDragging = true;
                  },
                  onDragleave: () => {
                    this.isDragging = false;
                  },
                  onDrop: (e) => this.onDrop(e),
                },
                [
                  h('div', { class: 'mf-dropzone-title' }, 'برای انتخاب یا کشیدن فایل‌های حجیم اینجا کلیک کنید'),
                  h(
                    'div',
                    { class: 'mf-dropzone-sub' },
                    'پشتیبانی از آپلود تکه‌ای برای فایل‌های پرحجم (PDF، مجموعه تصاویر صفحات نسخ خطی، Word) — بدون محدودیت ۴ مگابایت'
                  ),
                ]
              ),
              hasUploading
                ? h(
                    'div',
                    { class: 'mf-error', style: { color: '#d97706' } },
                    'لطفاً تا تکمیل آپلود فایل‌های در حال ارسال صبر کنید و سپس دکمه ذخیره را بزنید.'
                  )
                : null,
              h('div', { class: 'mf-list' }, cards),
            ]),
        }
      );
    },
  };

  const DetailManuscriptFiles = {
    props: ['index', 'resource', 'resourceName', 'resourceId', 'field'],
    mounted() {
      ensureStyles();
    },
    render() {
      const PanelItem = resolveComponent('PanelItem');
      const items = Array.isArray(this.field.value) ? this.field.value : [];

      return h(
        PanelItem,
        { index: this.index, field: this.field },
        {
          value: () =>
            items.length === 0
              ? h('span', { style: { color: '#94a3b8', fontSize: '13px' } }, 'فایلی ثبت نشده است.')
              : h(
                  'div',
                  { class: 'mf-detail-grid' },
                  items.map((item) =>
                    h('div', { key: item.id, class: 'mf-detail-card' }, [
                      h('div', { style: { fontWeight: '700', fontSize: '12px', marginBottom: '4px' } }, [
                        `${typeLabel(item.file_type, item.extension)} · ${item.human_size || ''}`,
                      ]),
                      h('div', { style: { fontSize: '12px', marginBottom: '4px', wordBreak: 'break-word' } }, item.title || item.original_name),
                      item.serve_url
                        ? h(
                            'a',
                            {
                              href: item.serve_url,
                              target: '_blank',
                              rel: 'noopener',
                              style: { fontSize: '11px', color: '#0284c7', fontWeight: '600' },
                            },
                            'مشاهده فایل'
                          )
                        : h('span', { style: { fontSize: '11px', color: '#d97706' } }, 'منتشر نشده'),
                    ])
                  )
                ),
        }
      );
    },
  };

  const IndexManuscriptFiles = {
    props: ['resourceName', 'field'],
    render() {
      const items = Array.isArray(this.field.value) ? this.field.value : [];
      return h('span', { style: { fontSize: '12px', fontWeight: '600' } }, `${items.length} فایل`);
    },
  };

  window.Nova.booting((app) => {
    app.component('form-manuscript-files', FormManuscriptFiles);
    app.component('detail-manuscript-files', DetailManuscriptFiles);
    app.component('index-manuscript-files', IndexManuscriptFiles);
  });
})();
