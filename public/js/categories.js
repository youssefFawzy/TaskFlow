function initCategoriesPage() {
  document.getElementById('category-icon').value = '✨';
  document.getElementById('add-category-form').addEventListener('submit', addCategory);
  document.getElementById('edit-category-form').addEventListener('submit', saveCategoryEdit);
  document.getElementById('categories-grid').addEventListener('click', handleCategoryAction);
  renderCategories();
}

function getVisibleCategories() {
  return Array.isArray(window.TASKFLOW_CATEGORIES) ? window.TASKFLOW_CATEGORIES : [];
}

function renderCategories() {
  const categoriesGrid = document.getElementById('categories-grid');
  const categories = getVisibleCategories();
  const admin = typeof isAdmin === 'function' && isAdmin();

  document.getElementById('category-count').textContent =
    `${categories.length} ${categories.length === 1 ? 'category' : 'categories'}`;
  categoriesGrid.innerHTML = categories.map((category) => {
    const total = Number(category.task_count || 0);
    const completed = Number(category.completed_count || 0);
    const progress = total ? Math.round(completed / total * 100) : 0;
    const id = escapeHTML(category.id);
    const color = /^#[0-9a-f]{6}$/i.test(String(category.color || '')) ? category.color : '#8b78ff';
    const owner = admin
      ? `<p class="category-owner">Created by ${escapeHTML(category.owner_name || category.owner_email || 'User')}</p>`
      : '';

    return `
      <article class="card category-card" style="--category-color:${color}">
        <a class="category-card-link" href="tasks?category=${encodeURIComponent(category.id)}" aria-label="View ${escapeHTML(category.name)} tasks">
          <div class="category-card-top">
            <span class="category-icon" aria-hidden="true">${escapeHTML(category.icon || '✨')}</span>
            ${category.is_default ? '<span class="badge badge-primary no-dot">Default</span>' : ''}
          </div>
          <h3 class="category-card-title">${escapeHTML(category.name)}</h3>
          ${owner}
          <p class="category-task-count">${total} ${total === 1 ? 'task' : 'tasks'}</p>
          <div class="category-progress-label"><span>Completion</span><strong>${progress}%</strong></div>
          <div class="category-progress-track" role="progressbar" aria-label="${escapeHTML(category.name)} completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${progress}">
            <span class="category-progress-fill" style="width:${progress}%"></span>
          </div>
        </a>
        <div class="category-card-actions">
          <button class="btn btn-ghost btn-sm" type="button" data-edit-category="${id}">${icon('edit')} Rename</button>
          <button class="btn btn-ghost btn-sm category-delete" type="button" data-delete-category="${id}">${icon('trash')} Delete</button>
        </div>
      </article>`;
  }).join('');
}

function handleCategoryAction(event) {
  const editButton = event.target.closest('[data-edit-category]');
  if (editButton) {
    openCategoryEditor(editButton.dataset.editCategory);
    return;
  }

  const deleteButton = event.target.closest('[data-delete-category]');
  if (deleteButton) deleteCategory(deleteButton.dataset.deleteCategory);
}

function openCategoryEditor(id) {
  const category = getVisibleCategories().find((item) => String(item.id) === String(id));
  if (!category) {
    showToast('Category not found.', 'error');
    return;
  }

  document.getElementById('edit-category-id').value = category.id;
  document.getElementById('edit-category-name').value = category.name;
  document.getElementById('edit-category-icon').value = category.icon || '✨';
  document.getElementById('edit-category-color').value = category.color || '#8b78ff';
  openModal('edit-category-modal');
}

async function addCategory(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const data = new FormData(form);
  try {
    await sendCategoryRequest('categories/create', {
      name: String(data.get('name') || '').trim(),
      icon: String(data.get('icon') || '').trim(),
      color: String(data.get('color') || '')
    });
    form.reset();
    document.getElementById('category-icon').value = '✨';
    document.getElementById('category-color').value = '#8b78ff';
    showToast('Category created.', 'success');
    window.location.reload();
  } catch (error) {
    showToast(error.message, 'warning');
  }
}

async function saveCategoryEdit(event) {
  event.preventDefault();
  const id = document.getElementById('edit-category-id').value;
  const name = document.getElementById('edit-category-name').value.trim();
  const iconValue = document.getElementById('edit-category-icon').value.trim();
  const color = document.getElementById('edit-category-color').value;

  try {
    await sendCategoryRequest('categories/update', { id, name, icon: iconValue, color });
    closeModal('edit-category-modal');
    showToast('Category updated.', 'success');
    window.location.reload();
  } catch (error) {
    showToast(error.message, 'warning');
  }
}

async function deleteCategory(id) {
  const category = getVisibleCategories().find((item) => String(item.id) === String(id));
  if (!category) return;

  const taskCount = Number(category.task_count || 0);
  const detail = taskCount
    ? `This category has ${taskCount} task${taskCount === 1 ? '' : 's'}. Those tasks will become uncategorized.`
    : 'This category will be permanently removed.';
  if (!await confirmDialog(`Delete “${category.name}”?`, detail, true)) return;

  try {
    await sendCategoryRequest('categories/delete', { id });
    showToast('Category deleted.', 'success');
    window.location.reload();
  } catch (error) {
    showToast(error.message, 'error');
  }
}

async function sendCategoryRequest(path, values) {
  const body = new URLSearchParams({
    ...values,
    _csrf: window.TASKFLOW_CSRF_TOKEN || ''
  });
  const response = await fetch(appUrl(path), {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
    },
    body
  });

  let result;
  try {
    result = await response.json();
  } catch {
    throw new Error('The server returned an unreadable response. Refresh the page and try again.');
  }
  if (!response.ok) throw new Error(result.error || 'The category could not be saved.');
  return result;
}
