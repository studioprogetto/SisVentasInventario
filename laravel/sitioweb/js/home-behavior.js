// INICIALIZACIÓN MEJORADA CON MANEJO DE ERRORES
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM Cargado - Inicializando sliders...');
        
        let slidersInitialized = 0;

        // Slider de Productos Populares
        try {
            const sliderMasComprados = new InfiniteSlider('cardsContainer', 'prevBtn', 'nextBtn');
            if (sliderMasComprados.container) {
                window.sliderMasComprados = sliderMasComprados;
                slidersInitialized++;
                console.log('✅ Slider Productos Populares inicializado');
            }
        } catch (error) {
            console.error('❌ Error en Slider Productos Populares:', error);
        }

        // Slider de Novedades
        try {
            const sliderNovedades = new InfiniteSlider('cardsContainerNovedades', 'prevBtnNovedades', 'nextBtnNovedades');
            if (sliderNovedades.container) {
                window.sliderNovedades = sliderNovedades;
                slidersInitialized++;
                console.log('✅ Slider Novedades inicializado');
            }
        } catch (error) {
            console.error('❌ Error en Slider Novedades:', error);
        }

        console.log(`🎯 Sliders inicializados: ${slidersInitialized}/2`);

        // ========== RESTO DEL CÓDIGO (MANTENER IGUAL) ==========
        // CONFIGURACIÓN INICIAL
        const header = document.querySelector(".bg-banner");
        const navbar = document.querySelector(".navbar");
        if (header && navbar) {
            document.body.style.paddingTop = (header.offsetHeight + navbar.offsetHeight) + "px";
        }

        // SISTEMA DE BÚSQUEDAS UNIFICADO
        const searchRoutes = {
            'inicio': 'index.php', 'home': 'index.php', 'productos': 'productos.php',
            'ofertas': 'ofertas.html', 'promociones': 'ofertas.html', 'contacto': 'contacto.html',
            'nosotros': 'nosotros.html', 'quienes somos': 'nosotros.html'
        };

        const normalize = (str) => str.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();

        function handleSearch(searchTerm, isGlobal = false) {
            const q = normalize(searchTerm);
            if (!q) return false;

            if (isGlobal) {
                window.location.href = `productos.php?q=${encodeURIComponent(q)}`;
                return true;
            }

            if (searchRoutes[q]) {
                window.location.href = searchRoutes[q];
                return true;
            }

            for (const key in searchRoutes) {
                if (q.includes(key)) {
                    window.location.href = searchRoutes[key];
                    return true;
                }
            }

            alert('No se encontró coincidencia. Prueba con: productos, ofertas, contacto, nosotros…');
            return false;
        }

        // Configurar buscadores
        const searchForm = document.getElementById('searchForm');
        const searchInput = document.getElementById('searchInput');
        if (searchForm && searchInput) {
            searchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                handleSearch(searchInput.value);
            });
        }

        document.querySelectorAll('nav form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const input = this.querySelector('input[type="search"]');
                if (input) handleSearch(input.value.trim(), true);
            });
        });

        // CONFIGURACIÓN WHATSAPP
        const hora = new Date().getHours();
        let saludo = "¡Buenas noches";
        if (hora >= 6 && hora < 12) saludo = "¡Buenos días";
        else if (hora >= 12 && hora < 19) saludo = "¡Buenas tardes";

        const texto = `${saludo}, Studio & Progetto!\n\nQuisiera más información sobre:\n1) Catálogo completo\n2) Precios y disponibilidad\n3) Servicios (impresión, escaneo, anillado)\n4) Promociones activas\n5) Dirección y horario\n\nGracias, quedo atent@ a su respuesta.`;

        const whatsappBtn = document.getElementById("whatsapp-btn");
        if (whatsappBtn) {
            whatsappBtn.href = `https://wa.me/51939275406?text=${encodeURIComponent(texto)}`;
        }

        // MODAL DE CONSENTIMIENTO
        const consentModal = document.getElementById('consent-modal');
        const modalOverlay = document.getElementById('modal-overlay');
        const btnAccept = document.getElementById('btn-accept');
        const btnDecline = document.getElementById('btn-decline');

        if (localStorage.getItem('consentShown') !== 'true') {
            setTimeout(() => {
                if (consentModal && modalOverlay) {
                    consentModal.style.display = 'block';
                    modalOverlay.style.display = 'block';
                }
            }, 2000);
        }

        if (btnAccept) {
            btnAccept.addEventListener('click', () => {
                if (consentModal && modalOverlay) {
                    consentModal.style.display = 'none';
                    modalOverlay.style.display = 'none';
                    localStorage.setItem('consentShown', 'true');
                    localStorage.setItem('consentAccepted', 'true');
                }
            });
        }

        if (btnDecline) {
            btnDecline.addEventListener('click', () => {
                if (consentModal && modalOverlay) {
                    consentModal.style.display = 'none';
                    modalOverlay.style.display = 'none';
                    localStorage.setItem('consentShown', 'true');
                    localStorage.setItem('consentAccepted', 'false');
                    alert('Puedes seguir consultando el catálogo como visitante.');
                }
            });
        }

        // ANIMACIONES
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) entry.target.classList.add('active');
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-zoom').forEach(observer.observe.bind(observer));

        // UTILIDADES
        window.cerrarSidebarMenu = function() {
            const sidebar = document.getElementById('sidebarMenu');
            if (sidebar && sidebar.classList.contains('show')) {
                new bootstrap.Collapse(sidebar).hide();
            }
        };
    });

    // Release the preloader even if an external resource fails.
const releasePreloader=()=>['preloader','overlayer'].forEach(id=>{const element=document.getElementById(id);if(element)element.style.display='none';});
window.addEventListener('load',releasePreloader,{once:true});
setTimeout(releasePreloader,3000);
