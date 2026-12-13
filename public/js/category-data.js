const DEFAULT_TASK_CATEGORIES = [
  { id: 'work', name: 'Work', icon: '💼', color: '#5684f4', isDefault: true },
  { id: 'personal', name: 'Personal', icon: '🏠', color: '#ee60b7', isDefault: true },
  { id: 'school', name: 'School', icon: '🎓', color: '#f5c342', isDefault: true },
  { id: 'health', name: 'Health', icon: '💚', color: '#32c98f', isDefault: true },
  { id: 'other', name: 'Other', icon: '✨', color: '#38bdf8', isDefault: true }
];

const TASK_CATEGORIES_STORAGE_KEY = 'todo_categories';
const TASK_CATEGORY_OVERRIDES_STORAGE_KEY = 'todo_category_overrides';

function getAllTaskCategories() {
  const stored = localStorage.getItem(TASK_CATEGORIES_STORAGE_KEY);
  if (stored === null) {
    saveTaskCategories(DEFAULT_TASK_CATEGORIES);
    return DEFAULT_TASK_CATEGORIES.map(category => ({ ...category }));
  }

  const parsed = JSON.parse(stored);
  if (!Array.isArray(parsed)) {
    throw new Error('Saved categories must be an array.');
  }

  let repairedStoredIcon = false;
  const categories = parsed.map(category => {
    if (!category || typeof category !== 'object' ||
      typeof category.id !== 'string' || typeof category.name !== 'string' ||
      typeof category.icon !== 'string' || !/^#[0-9a-f]{6}$/i.test(category.color)) {
      throw new Error('Saved category data is invalid.');
    }
    const defaultCategory = DEFAULT_TASK_CATEGORIES.find(item => item.id === category.id);
    const icon = defaultCategory && /(?:\u00f0\u0178|\u00e2\u0153|\u00c3\u0192|\u00c3\u201a)/u.test(category.icon)
      ? defaultCategory.icon
      : category.icon;
    if (icon !== category.icon) {
      repairedStoredIcon = true;
    }
    const normalizedCategory = {
      id: category.id,
      name: category.name,
      icon,
      color: category.color,
      isDefault: DEFAULT_TASK_CATEGORIES.some(item => item.id === category.id)
    };
    if (typeof category.ownerId === 'string') {
      normalizedCategory.ownerId = category.ownerId;
    }
    if (category.isGlobal === true) {
      normalizedCategory.isGlobal = true;
    }
    return normalizedCategory;
  });

  if (repairedStoredIcon) {
    saveTaskCategories(categories);
  }

  return categories;
}

function getTaskCategories() {
  const user = typeof getCurrentUser === 'function' ? getCurrentUser() : null;

  const categories = getAllTaskCategories().filter(category =>
    category.isDefault ||
    category.isGlobal ||
    !category.ownerId || // Older saved categories have no creator metadata.
    Boolean(user && category.ownerId === user.id)
  );

  if (!user) {
    return categories;
  }

  const storedOverrides = localStorage.getItem(TASK_CATEGORY_OVERRIDES_STORAGE_KEY);
  if (storedOverrides === null) {
    return categories;
  }

  const overridesByUser = JSON.parse(storedOverrides);
  if (!overridesByUser || typeof overridesByUser !== 'object' || Array.isArray(overridesByUser)) {
    throw new Error('Saved category overrides are invalid.');
  }

  const userOverrides = overridesByUser[user.id];
  if (!userOverrides) {
    return categories;
  }
  if (typeof userOverrides !== 'object' || Array.isArray(userOverrides)) {
    throw new Error('Saved category overrides are invalid.');
  }

  return categories.map(category => {
    const override = userOverrides[category.id];
    if (!override) {
      return category;
    }
    if (typeof override.name !== 'string' || typeof override.icon !== 'string' ||
      !/^#[0-9a-f]{6}$/i.test(override.color)) {
      throw new Error('Saved category override is invalid.');
    }
    return {
      ...category,
      name: override.name,
      icon: override.icon,
      color: override.color
    };
  });
}

function saveTaskCategoryOverride(userId, category) {
  const storedOverrides = localStorage.getItem(TASK_CATEGORY_OVERRIDES_STORAGE_KEY);
  const overridesByUser = storedOverrides === null ? {} : JSON.parse(storedOverrides);
  if (!overridesByUser || typeof overridesByUser !== 'object' || Array.isArray(overridesByUser)) {
    throw new Error('Saved category overrides are invalid.');
  }

  const userOverrides = overridesByUser[userId] || {};
  if (typeof userOverrides !== 'object' || Array.isArray(userOverrides)) {
    throw new Error('Saved category overrides are invalid.');
  }

  userOverrides[category.id] = {
    name: category.name,
    icon: category.icon,
    color: category.color
  };
  overridesByUser[userId] = userOverrides;
  localStorage.setItem(TASK_CATEGORY_OVERRIDES_STORAGE_KEY, JSON.stringify(overridesByUser));
}

function saveTaskCategories(categories) {
  localStorage.setItem(TASK_CATEGORIES_STORAGE_KEY, JSON.stringify(categories));
}

function findTaskCategory(id) {
  return getTaskCategories().find(category => category.id === id) || null;
}
