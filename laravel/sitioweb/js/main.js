

document.addEventListener("DOMContentLoaded", () => {
    console.log("✅ Script cargado desde main.js");

    const forms = document.querySelectorAll("form");
    console.log("📝 Forms encontrados:", forms.length);

    forms.forEach(form => {
        form.addEventListener("submit", (e) => {
            e.preventDefault();

            const input = form.querySelector("input[type='search']");
            const searchTerm = input.value.trim();

            console.log("⏎ Buscando:", searchTerm);

            if (searchTerm) {
                // 👇 AQUI pegamos el console.log de redirección
                console.log("🌐 Redirigiendo a:", "productos.html?search=" + encodeURIComponent(searchTerm));

                window.location.href = "productos.html?search=" + encodeURIComponent(searchTerm);
            }
        });
    });
});

  


// Función para abrir/cerrar el menú lateral
function toggleSidebarMenu() {
    const sidebar = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('menuOverlay');

    sidebar.classList.add('show');
    overlay.classList.add('show');
    document.body.style.overflow = 'hidden';

    // Agregar animación de entrada
    setTimeout(() => {
        sidebar.style.transform = 'translateX(0)';
    }, 10);
}

// Función para cerrar el menú lateral
function closeSidebarMenu() {
    const sidebar = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('menuOverlay');

    sidebar.classList.remove('show');
    overlay.classList.remove('show');
    document.body.style.overflow = '';

    // Reset transform
    sidebar.style.transform = '';
}

// Función mejorada para toggle de submenús
function toggleSubmenu(submenuId) {
    const submenu = document.getElementById(submenuId);
    const allSubmenus = document.querySelectorAll('.sidebar-submenu');

    // Cerrar otros submenús abiertos
    allSubmenus.forEach(menu => {
        if (menu.id !== submenuId && menu.classList.contains('show')) {
            menu.classList.remove('show');
        }
    });

    // Toggle del submenú actual con animación
    submenu.classList.toggle('show');

    // Scroll suave al submenú abierto
    if (submenu.classList.contains('show')) {
        setTimeout(() => {
            submenu.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });
        }, 300);
    }
}

// Event listeners mejorados
// Event listeners mejorados
document.addEventListener('DOMContentLoaded', function () {
    // Cerrar menú al hacer clic fuera
    document.addEventListener('click', function (e) {
        const sidebar = document.getElementById('sidebarMenu');
        const overlay = document.getElementById('menuOverlay');
        const toggleBtn = document.querySelector('button[onclick="toggleSidebarMenu()"]');

        // Verificar que los elementos existen y que el menú está abierto
        if (sidebar && overlay && toggleBtn && sidebar.classList.contains('show')) {
            // Solo cerrar el menú si:
            // 1. El clic NO fue dentro del sidebar
            // 2. El clic NO fue en el botón toggle
            // 3. El clic fue en el overlay o en un elemento dentro del overlay
            if (!sidebar.contains(e.target) &&
                e.target !== toggleBtn &&
                !toggleBtn.contains(e.target) &&
                (e.target === overlay || overlay.contains(e.target))) {
                closeSidebarMenu();
            }
        }
    });

    // Smooth scroll para enlaces internos
    const internalLinks = document.querySelectorAll('a[href^="#"]');
    internalLinks.forEach(link => {
        link.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href').substring(1);
            const targetElement = document.getElementById(targetId);

            if (targetElement) {
                e.preventDefault();
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Lazy loading para imágenes del carousel (opcional)
    const carouselImages = document.querySelectorAll('.carousel-item img');
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    observer.unobserve(img);
                }
            }
        });
    });

    carouselImages.forEach(img => {
        imageObserver.observe(img);
    });

    // Agregar efecto de hover a las cards
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function () {
            this.style.transform = 'translateY(-5px)';
            this.style.transition = 'all 0.3s ease';
        });

        card.addEventListener('mouseleave', function () {
            this.style.transform = 'translateY(0)';
        });
    });

    // Animación para botones
    const buttons = document.querySelectorAll('.btn-custom');
    buttons.forEach(btn => {
        btn.addEventListener('mouseenter', function () {
            this.style.transform = 'translateY(-2px)';
        });

        btn.addEventListener('mouseleave', function () {
            this.style.transform = 'translateY(0)';
        });
    });
});

// Función para manejar el redimensionamiento de ventana
window.addEventListener('resize', function () {
    // Cerrar menú en pantallas grandes
    if (window.innerWidth >= 1200) {
        closeSidebarMenu();
    }

    // Ajustar altura del carousel en móvil
    const carousel = document.querySelector('.carousel-inner');
    if (carousel && window.innerWidth <= 768) {
        carousel.style.height = '250px';
    } else if (carousel) {
        carousel.style.height = '400px';
    }
});

// Optimización de performance
let ticking = false;
function updateSidebar() {
    // Aquí puedes agregar lógica de actualización si es necesaria
    ticking = false;
}

function requestTick() {
    if (!ticking) {
        requestAnimationFrame(updateSidebar);
        ticking = true;
    }
}

// Prevenir zoom en double tap en iOS
let lastTouchEnd = 0;
document.addEventListener('touchend', function (event) {
    const now = (new Date()).getTime();
    if (now - lastTouchEnd <= 300) {
        event.preventDefault();
    }
    lastTouchEnd = now;
}, false);



// Product detail
$('.product-links-wap a').click(function () {
    var this_src = $(this).children('img').attr('src');
    $('#product-detail').attr('src', this_src);
    return false;
});
$('#btn-minus').click(function () {
    var val = $("#var-value").html();
    val = (val == '1') ? val : val - 1;
    $("#var-value").html(val);
    $("#product-quanity").val(val);
    return false;
});
$('#btn-plus').click(function () {
    var val = $("#var-value").html();
    val++;
    $("#var-value").html(val);
    $("#product-quanity").val(val);
    return false;
});
$('.btn-size').click(function () {
    var this_val = $(this).html();
    $("#product-size").val(this_val);
    $(".btn-size").removeClass('btn-secondary');
    $(".btn-size").addClass('btn-success');
    $(this).removeClass('btn-success');
    $(this).addClass('btn-secondary');
    return false;
});



document.addEventListener('DOMContentLoaded', function () {
    // Toggle de vista
    const gridViewBtn = document.getElementById('gridViewBtn');
    const listViewBtn = document.getElementById('listViewBtn');
    const productsGrid = document.getElementById('productsGrid');

    gridViewBtn.addEventListener('click', function () {
        gridViewBtn.classList.add('active');
        listViewBtn.classList.remove('active');
        productsGrid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(280px, 1fr))';
    });

    listViewBtn.addEventListener('click', function () {
        listViewBtn.classList.add('active');
        gridViewBtn.classList.remove('active');
        productsGrid.style.gridTemplateColumns = '1fr';
    });

    // Búsqueda de productos
 // Función combinada para filtrado y ordenamiento
function filterAndSortProducts() {
    const activeFilters = Array.from(document.querySelectorAll('.category-filter input[type="checkbox"]:checked'))
        .map(cb => cb.value);
    
    const sortValue = document.getElementById('sortSelect') ? document.getElementById('sortSelect').value : '';
    const searchTerm = document.getElementById('productSearch') ? document.getElementById('productSearch').value.toLowerCase() : '';
    
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        const category = card.dataset.category || '';
        const brand = card.dataset.brand || '';
        const name = card.querySelector('.product-name').textContent.toLowerCase();
        const productBrand = card.querySelector('.product-brand').textContent.toLowerCase();
        
        // Verificar filtros de categoría/marca
        const matchesFilter = activeFilters.length === 0 || 
                             activeFilters.includes(category) || 
                             activeFilters.includes(brand);
        
        // Verificar búsqueda
        const matchesSearch = searchTerm === '' || 
                             name.includes(searchTerm) || 
                             productBrand.includes(searchTerm);
        
        if (matchesFilter && matchesSearch) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
    
    // Aplicar ordenamiento si hay un valor seleccionado
    if (sortValue) {
        const visibleCards = Array.from(productCards).filter(card => card.style.display !== 'none');
        
        visibleCards.sort((a, b) => {
            const nameA = a.querySelector('.product-name').textContent.toLowerCase();
            const nameB = b.querySelector('.product-name').textContent.toLowerCase();
            const priceA = parseFloat(a.querySelector('.product-price').textContent.replace('S/', '').trim());
            const priceB = parseFloat(b.querySelector('.product-price').textContent.replace('S/', '').trim());
            const brandA = a.querySelector('.product-brand').textContent.toLowerCase();
            const brandB = b.querySelector('.product-brand').textContent.toLowerCase();

            switch (sortValue) {
                case 'name-asc':
                    return nameA.localeCompare(nameB);
                case 'name-desc':
                    return nameB.localeCompare(nameA);
                case 'price-asc':
                    return priceA - priceB;
                case 'price-desc':
                    return priceB - priceA;
                case 'brand-asc':
                    return brandA.localeCompare(brandB);
                case 'brand-desc':
                    return brandB.localeCompare(brandA);
                default:
                    return 0;
            }
        });

        // Reorganizar solo las tarjetas visibles
        const productsGrid = document.getElementById('productsGrid');
        if (productsGrid) {
            // Primero, recolocar todas las tarjetas no visibles al final
            productCards.forEach(card => {
                if (card.style.display === 'none') {
                    productsGrid.appendChild(card);
                }
            });
            
            // Luego, recolocar las tarjetas visibles en el orden correcto
            visibleCards.forEach(card => {
                productsGrid.insertBefore(card, productsGrid.firstChild);
            });
        }
    }
}

// Búsqueda de productos
const searchInput = document.getElementById('productSearch');
if (searchInput) {
    searchInput.addEventListener('input', filterAndSortProducts);
}

// Funcionalidad de filtros
const filterCheckboxes = document.querySelectorAll('.category-filter input[type="checkbox"]');
if (filterCheckboxes.length > 0) {
    filterCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', filterAndSortProducts);
    });
}

// Ordenamiento
const sortSelect = document.getElementById('sortSelect');
if (sortSelect) {
    sortSelect.addEventListener('change', filterAndSortProducts);
}

// Llamar a la función cuando la página cargue para aplicar cualquier filtro/ordenamiento inicial
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(filterAndSortProducts, 100);
});
});

// Función para el menú lateral (heredada de Semana2)
/* function toggleSubmenu(id) {
    const submenu = document.getElementById(id);
    if (submenu) {
        submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
    }
}
 */

document.addEventListener("DOMContentLoaded", () => {
    const productCards = document.querySelectorAll(".product-card");
    const modal = new bootstrap.Modal(document.getElementById("productModal"));

    productCards.forEach(card => {
        card.style.cursor = "pointer"; // cursor de clic
        card.addEventListener("click", () => {
            const name = card.querySelector(".product-name").textContent;
            const brand = card.querySelector(".product-brand").textContent;
            const price = card.querySelector(".product-price").textContent;
            const iconClass = card.querySelector(".product-image i").className;

            document.getElementById("modalProductName").textContent = name;
            document.getElementById("modalProductBrand").textContent = brand;
            document.getElementById("modalProductPrice").textContent = price;

            const icon = document.getElementById("modalProductIcon");
            icon.className = iconClass + " fa-5x"; // mantiene el ícono original del producto

            modal.show();
        });
    });
});


// portfolio filters with automatic cycling
$(window).on("load", function () {
    var $container = $(".portfolio-container");
    var $filters = $(".filters a");
    var currentIndex = 0;

    // Inicializar Isotope
    $container.isotope({
        filter: ".new",
        animationOptions: {
            duration: 750,
            easing: "linear",
            queue: false
        }
    });

    // Click manual en filtros
    $filters.click(function () {
        $filters.removeClass("active");
        $(this).addClass("active");
        var filterValue = $(this).attr("data-filter");
        $container.isotope({
            filter: filterValue,
            animationOptions: {
                duration: 750,
                easing: "linear",
                queue: false
            }
        });
        // actualizar índice actual para la rotación automática
        currentIndex = $filters.index(this);
        return false;
    });

    // Función para cambiar automáticamente cada 3 segundos
    setInterval(function () {
        currentIndex = (currentIndex + 1) % $filters.length;
        $filters.eq(currentIndex).trigger("click");
    }, 3000); // 3000 ms = 3 segundos
});


  
document.addEventListener("DOMContentLoaded", () => {
  const products = document.querySelectorAll(".product-card");
  const checkboxes = document.querySelectorAll(".category-filters input[type='checkbox']");
  const minPriceInput = document.getElementById("minPrice");
  const maxPriceInput = document.getElementById("maxPrice");
  const searchInput = document.getElementById("productSearch");

  const normalize = str => str
    .toLowerCase()
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "");

  function filterProducts() {
    const activeCategories = Array.from(document.querySelectorAll("#categoryFilters input:checked")).map(cb => cb.value);
    const activeBrands = Array.from(document.querySelectorAll("#brandFilters input:checked")).map(cb => cb.value);
    const minPrice = parseFloat(minPriceInput.value) || 0;
    const maxPrice = parseFloat(maxPriceInput.value) || Infinity;
    const searchTerm = normalize(searchInput.value);

    products.forEach(product => {
      const category = product.dataset.category;
      const brand = product.dataset.brand;
      const price = parseFloat(product.querySelector(".product-price").textContent.replace("S/","").trim());
      const name = normalize(product.querySelector(".product-name").textContent);
      const brandName = normalize(product.querySelector(".product-brand").textContent);

      const matchCategory = activeCategories.length === 0 || activeCategories.includes(category);
      const matchBrand = activeBrands.length === 0 || activeBrands.includes(brand);
      const matchPrice = price >= minPrice && price <= maxPrice;
      const matchSearch = searchTerm === "" || name.includes(searchTerm) || brandName.includes(searchTerm);

      if (matchCategory && matchBrand && matchPrice && matchSearch) {
        product.style.display = "block";
      } else {
        product.style.display = "none";
      }
    });
  }

  checkboxes.forEach(cb => cb.addEventListener("change", filterProducts));
  minPriceInput.addEventListener("input", filterProducts);
  maxPriceInput.addEventListener("input", filterProducts);
  searchInput.addEventListener("input", filterProducts);
});


  document.addEventListener("DOMContentLoaded", function () {
            const btn = document.querySelector('.pp-back-to-top');
            window.addEventListener('scroll', function () {
                if (window.scrollY > 300) {
                    btn.style.display = 'flex';
                } else {
                    btn.style.display = 'none';
                }
            });
            // Oculto por defecto
            btn.style.display = 'none';
            // Scroll suave al top
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });

        
        const hora = new Date().getHours();
        let saludo;
        if (hora >= 6 && hora < 12) {
            saludo = "¡Buenos días";
        } else if (hora >= 12 && hora < 19) {
            saludo = "¡Buenas tardes";
        } else {
            saludo = "¡Buenas noches";
        }

        const texto =
            `${saludo}, Studio & Progetto!\n\n` +
            "Quisiera más información sobre sus productos y servicios.\n\n" +
            "Me interesa conocer:\n" +
            "1) Catálogo completo\n" +
            "2) Precios y disponibilidad\n" +
            "3) Servicios (impresión, escaneo, anillado, etc.)\n" +
            "4) Promociones activas\n" +
            "5) Dirección y horario de atención\n\n" +
            "Gracias, quedo atent@ a su respuesta.";

        const mensaje = encodeURIComponent(texto);

        document.getElementById("whatsapp-btn").href =
            `https://wa.me/51939275406?text=${mensaje}`;



/* === BUSCADOR GLOBAL (Navbar → productos.html) === */



