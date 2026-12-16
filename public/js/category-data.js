/* Category records are supplied by the authenticated PHP controller. */
function getAllTaskCategories() {
  return Array.isArray(window.TASKFLOW_CATEGORIES)
    ? window.TASKFLOW_CATEGORIES.map((category) => ({ ...category }))
    : [];
}

function getTaskCategories() {
  return getAllTaskCategories();
}

function findTaskCategory(id) {
  return getTaskCategories().find((category) => String(category.id) === String(id)) || null;
}
