class InfiniteSlider {
        constructor(containerId, prevBtnId, nextBtnId) {
            this.container = document.getElementById(containerId);
            this.prevBtn = document.getElementById(prevBtnId);
            this.nextBtn = document.getElementById(nextBtnId);
            
            console.log(`Slider ${containerId}:`, {
                container: !!this.container,
                prevBtn: !!this.prevBtn,
                nextBtn: !!this.nextBtn
            });

            if (!this.container) {
                console.error(`Contenedor ${containerId} no encontrado`);
                return;
            }

            this.AUTOPLAY_DELAY = 4000;
            this.SCROLL_DURATION = 600;
            this.timerId = null;
            this.isPaused = false;
            this.isUserInteracting = false;
            this.isScrolling = false;
            
            this.originalCards = Array.from(this.container.children);
            this.originalCount = this.originalCards.length;
            
            if (this.originalCount === 0) {
                console.warn(`No hay cards en ${containerId}`);
                return;
            }

            this.init();
        }

        init() {
            this.createInfiniteTrack();
            this.setupEventListeners();
            this.startAutoPlay();
            console.log(`Slider inicializado con ${this.originalCount} cards`);
        }

        createInfiniteTrack() {
            // Limpiar clones existentes
            const existingClones = this.container.querySelectorAll('.clone');
            existingClones.forEach(clone => clone.remove());
            
            // Crear clones para efecto infinito
            this.originalCards.forEach(node => {
                const clone = node.cloneNode(true);
                clone.classList.add('clone');
                this.container.appendChild(clone);
            });

            this.allCards = Array.from(this.container.querySelectorAll('.card'));
            this.updateMeasurements();
            
            // Posicionar en el inicio del contenido original
            requestAnimationFrame(() => {
                this.container.scrollLeft = 0;
            });
        }

        updateMeasurements() {
            if (this.originalCount === 0) return;
            
            const firstCard = this.allCards[0];
            if (!firstCard) return;

            const cardStyle = window.getComputedStyle(firstCard);
            const containerStyle = window.getComputedStyle(this.container);
            
            // CALCULO CORREGIDO - Manejar valores no numéricos
            const marginLeft = parseInt(cardStyle.marginLeft) || 0;
            const marginRight = parseInt(cardStyle.marginRight) || 0;
            const gap = parseInt(containerStyle.gap) || 10; // Valor por defecto 10px
            
            this.cardWidth = firstCard.offsetWidth + marginLeft + marginRight + gap;
            this.originalContentWidth = this.cardWidth * this.originalCount;
            this.totalContentWidth = this.cardWidth * this.allCards.length;
            
            console.log('Medidas calculadas:', {
                cardWidth: this.cardWidth,
                originalContentWidth: this.originalContentWidth,
                totalContentWidth: this.totalContentWidth
            });
        }

        getCurrentIndex() {
            if (!this.cardWidth || this.cardWidth === 0) return 0;
            const scrollLeft = this.container.scrollLeft;
            return Math.round(scrollLeft / this.cardWidth) % this.originalCount;
        }

        scrollToIndex(index, behavior = 'smooth') {
            if (this.isScrolling || !this.cardWidth) return;
            
            this.isScrolling = true;
            const targetScroll = index * this.cardWidth;
            
            console.log(`Scroll to index ${index}, position: ${targetScroll}px`);
            
            this.container.scrollTo({
                left: targetScroll,
                behavior: behavior
            });

            // Liberar el bloqueo después de la animación
            setTimeout(() => {
                this.isScrolling = false;
            }, this.SCROLL_DURATION);
        }

        handleInfiniteScroll() {
            if (this.isScrolling || !this.originalContentWidth) return;

            const scrollLeft = this.container.scrollLeft;
            const containerWidth = this.container.clientWidth;
            
            // Si está al final, saltar al inicio sin animación
            if (scrollLeft >= this.originalContentWidth) {
                this.container.style.scrollBehavior = 'auto';
                this.container.scrollLeft = scrollLeft - this.originalContentWidth;
                this.container.style.scrollBehavior = 'smooth';
                console.log('Loop: final → inicio');
            }
            // Si está al inicio, saltar al final sin animación
            else if (scrollLeft <= 0) {
                this.container.style.scrollBehavior = 'auto';
                this.container.scrollLeft = this.originalContentWidth - containerWidth + scrollLeft;
                this.container.style.scrollBehavior = 'smooth';
                console.log('Loop: inicio → final');
            }
        }

        next() {
            if (this.isPaused || this.isUserInteracting || this.isScrolling || !this.cardWidth) {
                console.log('Next bloqueado:', {
                    isPaused: this.isPaused,
                    isUserInteracting: this.isUserInteracting,
                    isScrolling: this.isScrolling,
                    cardWidth: this.cardWidth
                });
                return;
            }
            
            const currentIndex = this.getCurrentIndex();
            const nextIndex = (currentIndex + 1) % this.originalCount;
            
            console.log(`Navegación NEXT: ${currentIndex} → ${nextIndex}`);
            
            // Si estamos en el último elemento original, hacer transición suave al primer clon
            if (currentIndex === this.originalCount - 1) {
                this.scrollToIndex(this.originalCount, 'smooth');
            } else {
                this.scrollToIndex(nextIndex, 'smooth');
            }
        }

        prev() {
            if (this.isPaused || this.isUserInteracting || this.isScrolling || !this.cardWidth) {
                console.log('Prev bloqueado:', {
                    isPaused: this.isPaused,
                    isUserInteracting: this.isUserInteracting,
                    isScrolling: this.isScrolling,
                    cardWidth: this.cardWidth
                });
                return;
            }
            
            const currentIndex = this.getCurrentIndex();
            let prevIndex = currentIndex - 1;
            
            console.log(`Navegación PREV: ${currentIndex} → ${prevIndex}`);
            
            // Si estamos en el primer elemento, ir al último clon
            if (currentIndex === 0) {
                prevIndex = this.originalCount - 1;
                this.scrollToIndex(this.originalCount + prevIndex, 'smooth');
            } else {
                this.scrollToIndex(prevIndex, 'smooth');
            }
        }

        setupEventListeners() {
            // Scroll events
            let scrollTimeout;
            this.container.addEventListener('scroll', () => {
                clearTimeout(scrollTimeout);
                scrollTimeout = setTimeout(() => {
                    this.handleInfiniteScroll();
                }, 50);
            }, { passive: true });

            // Mouse/Touch events
            const pauseInteraction = () => {
                this.isUserInteracting = true;
                this.pause();
                console.log('Interacción iniciada - pausado');
            };

            const resumeInteraction = () => {
                this.isUserInteracting = false;
                setTimeout(() => {
                    if (!this.isPaused) {
                        this.startAutoPlay();
                        console.log('Interacción terminada - reanudado');
                    }
                }, 1000);
            };

            this.container.addEventListener('mousedown', pauseInteraction);
            this.container.addEventListener('touchstart', pauseInteraction, { passive: true });
            
            document.addEventListener('mouseup', resumeInteraction);
            document.addEventListener('touchend', resumeInteraction, { passive: true });

            // Hover events
            this.container.addEventListener('mouseenter', () => {
                this.pause();
                console.log('Hover - pausado');
            });
            this.container.addEventListener('mouseleave', () => {
                if (!this.isUserInteracting) {
                    this.startAutoPlay();
                    console.log('Hover terminado - reanudado');
                }
            });

            // Visibility change
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.pause();
                    console.log('Página oculta - pausado');
                } else {
                    if (!this.isUserInteracting && !this.isPaused) {
                        this.startAutoPlay();
                        console.log('Página visible - reanudado');
                    }
                }
            });

            // Navigation buttons - CORREGIDO CON VERIFICACIÓN
            if (this.prevBtn) {
                this.prevBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Botón PREV clickeado');
                    this.pause();
                    this.prev();
                    this.restartAutoPlayDelayed();
                });
            } else {
                console.warn('Botón PREV no encontrado');
            }

            if (this.nextBtn) {
                this.nextBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Botón NEXT clickeado');
                    this.pause();
                    this.next();
                    this.restartAutoPlayDelayed();
                });
            } else {
                console.warn('Botón NEXT no encontrado');
            }

            // Keyboard navigation
            this.container.setAttribute('tabindex', '0');
            this.container.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    this.pause();
                    this.prev();
                    this.restartAutoPlayDelayed();
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    this.pause();
                    this.next();
                    this.restartAutoPlayDelayed();
                }
            });

            // Window resize
            let resizeTimeout;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(() => {
                    console.log('Redimensionando - actualizando medidas');
                    this.updateMeasurements();
                    this.handleInfiniteScroll();
                }, 250);
            });
        }

        startAutoPlay() {
            this.stopAutoPlay();
            this.timerId = setInterval(() => {
                this.next();
            }, this.AUTOPLAY_DELAY);
            console.log('AutoPlay iniciado');
        }

        stopAutoPlay() {
            if (this.timerId) {
                clearInterval(this.timerId);
                this.timerId = null;
                console.log('AutoPlay detenido');
            }
        }

        pause() {
            this.isPaused = true;
            this.stopAutoPlay();
        }

        resume() {
            this.isPaused = false;
            this.startAutoPlay();
        }

        restartAutoPlayDelayed() {
            setTimeout(() => {
                if (!this.isPaused) {
                    this.startAutoPlay();
                    console.log('AutoPlay reiniciado');
                }
            }, this.AUTOPLAY_DELAY);
        }
    }

    