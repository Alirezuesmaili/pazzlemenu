let menuData = null;

document.addEventListener('DOMContentLoaded', async () => {
  try {
    const authRes = await fetch('check_auth.php');
    if (!authRes.ok) { window.location.href = 'login.php'; return; }
  } catch (e) { window.location.href = 'login.php'; return; }

  loadMenuData();
});

async function loadMenuData() {
  try {
    const res = await fetch('menu.json?t=' + new Date().getTime());
    menuData = await res.json();
    renderAdminUI();
  } catch (error) { alert('خطا در خواندن فایل menu.json'); }
}

function renderAdminUI() {
  const container = document.getElementById('admin-categories');
  container.innerHTML = '';

  menuData.categories.forEach((category, catIndex) => {
    const card = document.createElement('div');
    card.className = 'category-card';
    
    const itemsHtml = category.items && category.items.length > 0 ? '' : '<p style="color:var(--color-mid); text-align:center; padding:1rem;">آیتمی وجود ندارد. روی دکمه افزودن کلیک کنید.</p>';

    // ... کدهای قبلی ...
    card.innerHTML = `
      <div class="category-card-header">
        <h2>${category.name}</h2>
        <button class="btn-add-item" onclick="addNewItem(${catIndex})">+ افزودن آیتم</button>
      </div>
      
      <!-- این خط اضافه شد (هدر جدول) -->
      <div class="table-header">
        <span class="th-name">نام آیتم</span>
        <span class="th-desc">توضیحات</span>
        <span class="th-price">قیمت</span>
        <span class="th-action"></span>
      </div>
      
      <div class="items-container" id="items-container-${catIndex}">
    // ... ادامه کد ...
    `;
    container.appendChild(card);

    if (category.items && category.items.length > 0) {
      const itemsContainer = document.getElementById(`items-container-${catIndex}`);
      renderItemsForCategory(itemsContainer, category.items, catIndex);
    }
  });
}

function renderItemsForCategory(container, items, catIndex) {
  container.innerHTML = '';
  items.forEach((item, itemIndex) => {
    const row = document.createElement('div');
    row.className = 'item-row';
    
    // استفاده از oninput برای اعمال آنی جداکننده
    row.innerHTML = `
      <input type="text" class="input-name" placeholder="نام آیتم" value="${item.name}" onchange="updateItem(${catIndex}, ${itemIndex}, 'name', this.value)">
      <input type="text" class="input-desc" placeholder="توضیحات" value="${item.desc || ''}" onchange="updateItem(${catIndex}, ${itemIndex}, 'desc', this.value)">
      
      <input type="text" class="input-price" placeholder="قیمت" value="${item.price}" 
             oninput="formatPriceInput(this, ${catIndex}, ${itemIndex})">
             
      <button class="btn-delete-item" onclick="deleteItem(${catIndex}, ${itemIndex})" title="حذف">✕</button>
    `;
    container.appendChild(row);
  });
}

// ===== تابع جدید برای جدا کردن آنی ارقام حین تایپ =====
window.formatPriceInput = function(inputElement, catIndex, itemIndex) {
  // ۱. هر کاراکتری غیر از عدد رو از مقدار فعلی فیلد پاک میکنیم
  let rawValue = inputElement.value.replace(/\D/g, '');
  
  // ۲. با یه عبارت منظم (Regex) هر سه رقم از آخر یه کاما می‌ذاریم
  let formattedValue = rawValue.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  
  // ۳. مقدار جدید رو توی فیلد می‌ریزیم
  inputElement.value = formattedValue;
  
  // ۴. مقدار نهایی رو توی حافظه ذخیره میکنیم تا موقع ذخیره شدن، درست ثبت بشه
  if (menuData.categories[catIndex] && menuData.categories[catIndex].items[itemIndex]) {
    menuData.categories[catIndex].items[itemIndex].price = formattedValue;
  }
};

// ===== تابع جدید برای جدا کردن سه رقم سه رقم =====
function formatPrice(value) {
  // ۱. هر کاراکتری غیر از عدد رو حذف میکنیم (مثل کاما یا تومان)
  let cleanValue = value.replace(/\D/g, '');
  
  // ۲. اگر خالی بود، خالی برمی‌گردونیم
  if (cleanValue === '') return '';
  
  // ۳. با یه عبارت منظم (Regex) هر سه رقم از آخر یه کاما می‌ذاریم
  return cleanValue.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

document.getElementById('btn-add-category').addEventListener('click', () => {
  const catName = prompt('نام دسته‌بندی جدید را وارد کنید (مثلاً: بستنی):');
  if (catName && catName.trim() !== '') {
    const newId = 'cat-' + Date.now();
    menuData.categories.push({ id: newId, name: catName.trim(), icon: 'default', items: [] });
    renderAdminUI();
    showToast('دسته جدید ساخته شد. حالا می‌توانید آیتم اضافه کنید.');
  }
});

window.updateItem = function(catIndex, itemIndex, field, newValue) {
  menuData.categories[catIndex].items[itemIndex][field] = newValue;
};

window.deleteItem = function(catIndex, itemIndex) {
  if (confirm('آیا از حذف این آیتم مطمئن هستی؟')) {
    menuData.categories[catIndex].items.splice(itemIndex, 1);
    renderAdminUI();
  }
};

window.addNewItem = function(catIndex) {
  if (!menuData.categories[catIndex].items) menuData.categories[catIndex].items = [];
  menuData.categories[catIndex].items.push({ name: "آیتم جدید", desc: "توضیحات", price: "0" });
  renderAdminUI();
  showToast('آیتم جدید اضافه شد.');
};

document.getElementById('btn-save-json').addEventListener('click', async () => {
  try {
    const res = await fetch('save_menu.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(menuData)
    });
    if (res.ok) showToast('تغییرات مستقیم روی سایت ذخیره شد!');
    else alert('خطا در ذخیره‌سازی. آیا فایل PHP روی هاست شما فعال است؟');
  } catch (error) { alert('خطای شبکه یا عدم دسترسی به PHP.'); }
});

document.getElementById('btn-reload').addEventListener('click', () => {
  if(confirm('تغییرات ذخیره نشده پاک می‌شن. ادامه می‌دی؟')) loadMenuData();
});

function showToast(message) {
  const toast = document.getElementById('toast');
  toast.textContent = message;
  toast.classList.add('show');
  setTimeout(() => { toast.classList.remove('show'); }, 3000);
}