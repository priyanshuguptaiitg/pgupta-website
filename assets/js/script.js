// Modern Portfolio JavaScript - Performance Optimized with Intersection Observer
// Executive-Scannable Portfolio Enhancement Script

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all portfolio functionality
    initSiteDomain();
    initScrollAnimations();
    initInteractiveFeatures();
    initAccessibility();
    initPerformanceOptimizations();
    initNavigation();
    initTestimonialsCarousel();
    calculateDurations();
    
    // Console log for development
    console.log('🚀 Portfolio loaded successfully - Executive-ready design active');
});

/**
 * Derive the site's own URLs from the current origin so no domain is ever
 * hardcoded: og/twitter meta tags and the Website contact card always
 * advertise wherever the site is actually served from (custom domain,
 * *.vercel.app preview, localhost). Static relative fallbacks in the HTML
 * cover crawlers that do not execute JavaScript.
 */
function initSiteDomain() {
    const origin = window.location.origin;

    document.querySelectorAll('meta[property="og:url"], meta[property="twitter:url"]')
        .forEach(meta => meta.setAttribute('content', origin + '/'));

    document.querySelectorAll('meta[property="og:image"], meta[property="twitter:image"]')
        .forEach(meta => meta.setAttribute('content', origin + '/assets/images/profile.jpg'));

    const siteLink = document.querySelector('[data-site-link]');
    if (siteLink) siteLink.setAttribute('href', origin);

    const siteHost = document.querySelector('[data-site-host]');
    if (siteHost) siteHost.textContent = window.location.hostname;
}

/**
 * Initialize scroll-based animations using Intersection Observer for performance
 */
function initScrollAnimations() {
    // High-performance animation observer with optimized thresholds
    const observerOptions = {
        threshold: [0, 0.1, 0.5, 1],
        rootMargin: '0px 0px -50px 0px',
        passive: true
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            const target = entry.target;
            
            if (entry.isIntersecting) {
                // Staggered animation for section contents
                if (target.classList.contains('section-content')) {
                    setTimeout(() => {
                        target.classList.add('animate-in');
                    }, getStaggerDelay(target));
                }
                
                // Special animations for metrics cards
                if (target.classList.contains('metric-card')) {
                    animateMetricCard(target);
                }
                
                // Animate achievement badges
                if (target.classList.contains('achievement-badge')) {
                    animateAchievementBadge(target);
                }
                
                // Project card animations
                if (target.classList.contains('project-card')) {
                    animateProjectCard(target);
                }
            }
        });
    }, observerOptions);

    // Observe all animatable elements
    document.querySelectorAll('.section-content, .metric-card, .achievement-badge, .project-card').forEach(el => {
        observer.observe(el);
    });
}

/**
 * Calculate stagger delay for section animations
 */
function getStaggerDelay(element) {
    const sections = document.querySelectorAll('.section-content');
    const index = Array.from(sections).indexOf(element);
    return index * 150; // 150ms stagger
}

/**
 * Animate metric cards with number counting
 */
function animateMetricCard(card) {
    // Prevent re-animation if already animated
    if (card.dataset.animated === 'true') return;
    card.dataset.animated = 'true';
    
    const numberElement = card.querySelector('.metric-number');
    if (!numberElement) return;
    
    const finalValue = numberElement.textContent.trim();
    const isPercentage = finalValue.includes('%');
    const isPlus = finalValue.includes('+');
    
    // Extract numeric value properly
    let numericValue = parseInt(finalValue.replace(/[^0-9]/g, ''));
    if (isNaN(numericValue) || numericValue === 0) {
        console.log(`Skipping animation for: ${finalValue} - no valid numeric value`);
        return;
    }
    
    console.log(`Animating metric: ${finalValue}, parsed value: ${numericValue}, isPercentage: ${isPercentage}, isPlus: ${isPlus}`);
    
    // Store original value and start from 0
    const originalText = finalValue;
    
    // Animate number counting
    let currentValue = 0;
    const increment = numericValue / 50; // 50 steps for smoother animation
    const duration = 1500; // 1.5 seconds
    const stepTime = duration / 50;
    
    const counter = setInterval(() => {
        currentValue += increment;
        
        if (currentValue >= numericValue) {
            currentValue = numericValue;
            clearInterval(counter);
            // Ensure final value matches exactly
            numberElement.textContent = originalText;
        } else {
            let displayValue = Math.floor(currentValue);
            
            // Format based on original format
            if (isPercentage) {
                numberElement.textContent = displayValue + '%';
            } else if (isPlus) {
                numberElement.textContent = displayValue + '+';
            } else {
                numberElement.textContent = displayValue.toString();
            }
        }
    }, stepTime);
    
    // Add visual emphasis
    card.style.transform = 'translateY(-4px) scale(1.02)';
    setTimeout(() => {
        card.style.transform = '';
    }, 600);
}

/**
 * Animate achievement badges with sequential reveals
 */
function animateAchievementBadge(badge) {
    const icon = badge.querySelector('.achievement-icon');
    if (icon) {
        icon.style.transform = 'scale(0)';
        icon.style.transition = 'transform 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
        
        setTimeout(() => {
            icon.style.transform = 'scale(1.2)';
            setTimeout(() => {
                icon.style.transform = 'scale(1)';
            }, 200);
        }, 100);
    }
}

/**
 * Animate project cards with enhanced hover states
 */
function animateProjectCard(card) {
    const icon = card.querySelector('.project-icon');
    const techTags = card.querySelectorAll('.tech-tag');
    
    // Animate project icon
    if (icon) {
        icon.style.transform = 'scale(0) rotate(-180deg)';
        icon.style.transition = 'transform 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
        
        setTimeout(() => {
            icon.style.transform = 'scale(1) rotate(0deg)';
        }, 200);
    }
    
    // Staggered tech tag animations
    techTags.forEach((tag, index) => {
        tag.style.opacity = '0';
        tag.style.transform = 'translateY(10px)';
        tag.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        
        setTimeout(() => {
            tag.style.opacity = '1';
            tag.style.transform = 'translateY(0)';
        }, 300 + (index * 50));
    });
}

/**
 * Initialize interactive features and enhanced user experience
 */
function initInteractiveFeatures() {
    // Enhanced card hover effects
    initCardHoverEffects();
    
    // Status badge pulse animation
    initStatusBadgeAnimation();
    
    // Smooth scrolling for anchor links
    initSmoothScrolling();
    
    // Quick action button enhancements
    initQuickActionEnhancements();
    
    // Dynamic typing effect for hero subtitle
    initHeroTypingEffect();
    
    // Project carousel interactions
    initProjectCarousel();
}

/**
 * Enhanced hover effects for all interactive cards
 */
function initCardHoverEffects() {
    const interactiveCards = document.querySelectorAll(
        '.metric-card, .role-card, .education-card, .skills-category, .project-card, .testimonial-card, .achievement-badge'
    );
    
    interactiveCards.forEach(card => {
        // Mouse enter effects
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
            this.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.25)';
            this.style.zIndex = '10';
            
            // Add glow effect
            const cardType = getCardType(this);
            this.style.boxShadow = `0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 20px ${getGlowColor(cardType)}`;
        });
        
        // Mouse leave effects
        card.addEventListener('mouseleave', function() {
            this.style.transform = '';
            this.style.boxShadow = '';
            this.style.zIndex = '';
        });
        
        // Click animation
        card.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(-6px) scale(0.98)';
        });
        
        card.addEventListener('mouseup', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
        });
    });
}

/**
 * Get card type for styling
 */
function getCardType(card) {
    if (card.classList.contains('metric-card')) return 'metric';
    if (card.classList.contains('project-card')) return 'project';
    if (card.classList.contains('skills-category')) return 'skills';
    if (card.classList.contains('achievement-badge')) return 'achievement';
    return 'default';
}

/**
 * Get glow color based on card type
 */
function getGlowColor(type) {
    const colors = {
        metric: 'rgba(16, 185, 129, 0.3)',
        project: 'rgba(59, 130, 246, 0.3)',
        skills: 'rgba(234, 88, 12, 0.3)',
        achievement: 'rgba(168, 85, 247, 0.3)',
        default: 'rgba(59, 130, 246, 0.2)'
    };
    return colors[type] || colors.default;
}

/**
 * Status badge pulse animation
 */
function initStatusBadgeAnimation() {
    const statusBadge = document.querySelector('.status-badge');
    if (!statusBadge) return;
    
    // Enhanced pulse effect
    setInterval(() => {
        statusBadge.style.transform = 'scale(1.05)';
        statusBadge.style.boxShadow = '0 0 20px rgba(16, 185, 129, 0.5)';
        
        setTimeout(() => {
            statusBadge.style.transform = '';
            statusBadge.style.boxShadow = '';
        }, 300);
    }, 3000);
    
    // Interactive click effect
    statusBadge.addEventListener('click', function() {
        this.style.animation = 'none';
        setTimeout(() => {
            this.style.animation = '';
        }, 10);
        
        // Show availability message
        showAvailabilityMessage();
    });
}

/**
 * Show availability message when status badge is clicked
 */
function showAvailabilityMessage() {
    const message = document.createElement('div');
    message.textContent = 'Available for new opportunities! Let\'s connect 🚀';
    message.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #059669, #10b981);
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 0.75rem;
        font-weight: 600;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        z-index: 1000;
        transform: translateX(400px);
        transition: transform 0.3s ease;
    `;
    
    document.body.appendChild(message);
    
    // Slide in
    setTimeout(() => {
        message.style.transform = 'translateX(0)';
    }, 10);
    
    // Auto remove
    setTimeout(() => {
        message.style.transform = 'translateX(400px)';
        setTimeout(() => {
            document.body.removeChild(message);
        }, 300);
    }, 3000);
}

/**
 * Smooth scrolling for anchor links
 */
function initSmoothScrolling() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start',
                    inline: 'nearest'
                });
                
                // Add highlight effect to target section
                target.style.backgroundColor = 'rgba(59, 130, 246, 0.05)';
                setTimeout(() => {
                    target.style.backgroundColor = '';
                }, 2000);
            }
        });
    });
}

/**
 * Quick action button enhancements
 */
function initQuickActionEnhancements() {
    const quickActions = document.querySelectorAll('.quick-action');
    
    quickActions.forEach(action => {
        // Enhanced ripple effect
        action.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
                background: rgba(255, 255, 255, 0.5);
                border-radius: 50%;
                transform: scale(0);
                animation: ripple 0.6s ease-out;
                pointer-events: none;
            `;
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
        
        // Track clicks for analytics
        action.addEventListener('click', function() {
            const actionType = this.textContent.trim();
            console.log(`Quick action clicked: ${actionType}`);
            
            // You can add analytics tracking here
            if (typeof gtag !== 'undefined') {
                gtag('event', 'quick_action_click', {
                    'action_type': actionType,
                    'event_category': 'engagement'
                });
            }
        });
    });
    
    // Add ripple animation CSS
    const style = document.createElement('style');
    style.textContent = `
        @keyframes ripple {
            0% { transform: scale(0); opacity: 1; }
            100% { transform: scale(2); opacity: 0; }
        }
        .quick-action { position: relative; overflow: hidden; }
    `;
    document.head.appendChild(style);
}

/**
 * Navigation subtitle typing effect
 */
function initHeroTypingEffect() {
    const subtitle = document.getElementById('navSubtitle');
    if (!subtitle) {
        console.log('navSubtitle element not found');
        return;
    }
    
    console.log('Starting typing effect for navigation subtitle');
    
    const words = ['Product Leader', 'Technology Strategist', 'Innovation Driver', 'Results Catalyst'];
    let wordIndex = 0;
    let charIndex = 0;
    let isDeleting = false;
    
    function typeEffect() {
        const currentWord = words[wordIndex];
        
        if (!isDeleting) {
            subtitle.textContent = 'Product & ' + currentWord.substring(0, charIndex);
            charIndex++;
            
            if (charIndex > currentWord.length) {
                isDeleting = true;
                setTimeout(typeEffect, 1500); // Pause at end
                return;
            }
        } else {
            subtitle.textContent = 'Product & ' + currentWord.substring(0, charIndex);
            charIndex--;
            
            if (charIndex === 0) {
                isDeleting = false;
                wordIndex = (wordIndex + 1) % words.length;
            }
        }
        
        setTimeout(typeEffect, isDeleting ? 50 : 100);
    }
    
    // Start typing effect after 1 second to ensure DOM is ready
    setTimeout(() => {
        typeEffect();
    }, 1000);
}

/**
 * Project carousel functionality
 */
function initProjectCarousel() {
    loadProjectsFromJSON();
}

/**
 * Load projects from JSON file and initialize carousel
 */
async function loadProjectsFromJSON() {
    try {
        const response = await fetch('projects/projects.json');
        const projects = await response.json();
        
        renderProjects(projects);
        renderCarouselIndicators(projects.length);
        initCarouselControls();
    } catch (error) {
        console.error('Error loading projects:', error);
        // Fallback to show message
        document.getElementById('projectCarousel').innerHTML = '<div class="error-message">Unable to load projects</div>';
    }
}

/**
 * Render project cards dynamically
 */
function renderProjects(projects) {
    const carousel = document.getElementById('projectCarousel');
    
    const projectsHTML = projects.map((project, index) => {
        const actionsHTML = (project.actions || []).map(action => {
            // Map action kind to button classes: "live" is the primary
            // variant for running apps, "primary" is the showcase page,
            // "secondary" is the quiet companion button.
            const kindClass = action.kind === 'live'
                ? 'project-link--primary project-link--live'
                : `project-link--${action.kind}`;
            const downloadAttr = action.download ? ' download' : '';
            
            return `
                <a href="${action.href}" class="project-link ${kindClass}"${downloadAttr} target="_blank" rel="noopener noreferrer">
                    ${action.label}
                </a>`;
        }).join('');
        
        return `
        <div class="project-card ${index === 0 ? 'active' : ''}" data-project="${project.id}">
            <div class="project-icon">${project.icon}</div>
            <h3 class="project-title">${project.title}</h3>
            <p class="project-description">${project.description}</p>
            <div class="project-tech">
                ${project.tech.map(tech => `<span class="tech-tag">${tech}</span>`).join('')}
            </div>
            <div class="project-impact">${project.impact}</div>
            <div class="project-links">
                ${actionsHTML}
            </div>
        </div>`;
    }).join('');
    
    carousel.innerHTML = projectsHTML;
}

/**
 * Render carousel indicators dynamically
 */
function renderCarouselIndicators(projectCount) {
    const indicatorsContainer = document.getElementById('carouselIndicators');
    
    const indicatorsHTML = Array.from({length: projectCount}, (_, index) => 
        `<span class="indicator ${index === 0 ? 'active' : ''}" data-slide="${index}"></span>`
    ).join('');
    
    indicatorsContainer.innerHTML = indicatorsHTML;
}

/**
 * Initialize carousel controls and functionality
 */
function initCarouselControls() {
    const carousel = document.getElementById('projectCarousel');
    const cards = document.querySelectorAll('.project-card');
    const indicators = document.querySelectorAll('.projects-carousel-wrapper .indicator');
    const prevBtn = document.querySelector('.prev-btn');
    const nextBtn = document.querySelector('.next-btn');
    let currentSlide = 0;
    let autoPlayInterval;
    
    // Initialize carousel
    showSlide(0);
    startAutoPlay();
    
    // Navigation button events (circular)
    prevBtn.addEventListener('click', () => {
        const prevIndex = currentSlide > 0 ? currentSlide - 1 : cards.length - 1;
        navigateSlide(prevIndex);
    });
    
    nextBtn.addEventListener('click', () => {
        const nextIndex = (currentSlide + 1) % cards.length;
        navigateSlide(nextIndex);
    });
    
    // Indicator events
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            navigateSlide(index);
        });
    });
    
    // Whole-card click opens the primary action;
    // the buttons themselves handle their own navigation
    cards.forEach(card => {
        card.addEventListener('click', (e) => {
            if (e.target.closest('.project-link')) return;
            const primaryAction = card.querySelector('.project-link');
            if (primaryAction) {
                window.open(primaryAction.getAttribute('href'), '_blank', 'noopener');
            }
        });
    });
    
    // Pause on hover
    carousel.addEventListener('mouseenter', () => {
        clearInterval(autoPlayInterval);
    });
    
    carousel.addEventListener('mouseleave', () => {
        startAutoPlay();
    });
    
    // Keyboard navigation (circular)
    document.addEventListener('keydown', (e) => {
        if (e.target.closest('.projects-carousel-wrapper')) {
            switch(e.key) {
                case 'ArrowLeft':
                    e.preventDefault();
                    const prevIndex = currentSlide > 0 ? currentSlide - 1 : cards.length - 1;
                    navigateSlide(prevIndex);
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    const nextIndex = (currentSlide + 1) % cards.length;
                    navigateSlide(nextIndex);
                    break;
            }
        }
    });
    
    function showSlide(index) {
        // Update cards
        cards.forEach((card, i) => {
            card.classList.toggle('active', i === index);
        });
        
        // Update indicators
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === index);
        });
        
        // Navigation buttons always enabled for circular carousel
        prevBtn.disabled = false;
        nextBtn.disabled = false;
        
        currentSlide = index;
    }
    
    function navigateSlide(index) {
        // Handle circular navigation
        if (index < 0) index = cards.length - 1;
        if (index >= cards.length) index = 0;
        
        showSlide(index);
        
        // Reset auto-play timer
        clearInterval(autoPlayInterval);
        startAutoPlay();
        
        // Analytics tracking
        const projectTitle = cards[index].querySelector('.project-title').textContent;
        console.log(`Project carousel navigated to: ${projectTitle}`);
        
        if (typeof gtag !== 'undefined') {
            gtag('event', 'project_carousel_navigate', {
                'project_name': projectTitle,
                'slide_index': index,
                'event_category': 'projects'
            });
        }
    }
    
    function startAutoPlay() {
        autoPlayInterval = setInterval(() => {
            const nextIndex = (currentSlide + 1) % cards.length;
            navigateSlide(nextIndex);
        }, 5000); // 5 seconds - circular auto-play
    }
    
    
    // Tech tag interactions for carousel
    cards.forEach(card => {
        const techTags = card.querySelectorAll('.tech-tag');
        techTags.forEach(tag => {
            tag.addEventListener('click', function(e) {
                e.stopPropagation();
                highlightSimilarTechnologies(this.textContent);
            });
        });
    });
}

/**
 * Highlight similar technologies across projects
 */
function highlightSimilarTechnologies(technology) {
    const allTechTags = document.querySelectorAll('.tech-tag');
    
    // Remove previous highlights
    allTechTags.forEach(tag => {
        tag.style.backgroundColor = '';
        tag.style.color = '';
        tag.style.transform = '';
    });
    
    // Highlight matching technologies
    allTechTags.forEach(tag => {
        if (tag.textContent === technology) {
            tag.style.backgroundColor = '#3b82f6';
            tag.style.color = 'white';
            tag.style.transform = 'scale(1.1)';
        }
    });
    
    // Reset highlights after 3 seconds
    setTimeout(() => {
        allTechTags.forEach(tag => {
            tag.style.backgroundColor = '';
            tag.style.color = '';
            tag.style.transform = '';
        });
    }, 3000);
}

/**
 * Initialize accessibility features
 */
function initAccessibility() {
    // Enhanced keyboard navigation
    initKeyboardNavigation();
    
    // Screen reader enhancements
    initScreenReaderSupport();
    
    // Focus management
    initFocusManagement();
    
    // High contrast mode detection
    initHighContrastSupport();
}

/**
 * Enhanced keyboard navigation
 */
function initKeyboardNavigation() {
    document.addEventListener('keydown', function(e) {
        // Show focus indicators when using keyboard
        if (e.key === 'Tab') {
            document.body.classList.add('keyboard-navigation');
        }
        
        // Quick navigation shortcuts
        if (e.ctrlKey || e.metaKey) {
            switch(e.key) {
                case '1':
                    e.preventDefault();
                    scrollToSection('hero');
                    break;
                case '2':
                    e.preventDefault();
                    scrollToSection('journey');
                    break;
                case '3':
                    e.preventDefault();
                    scrollToSection('education');
                    break;
                case '4':
                    e.preventDefault();
                    scrollToSection('skills');
                    break;
                case '5':
                    e.preventDefault();
                    scrollToSection('projects');
                    break;
                case '6':
                    e.preventDefault();
                    scrollToSection('validation');
                    break;
            }
        }
    });
    
    // Remove keyboard navigation class on mouse use
    document.addEventListener('mousedown', function() {
        document.body.classList.remove('keyboard-navigation');
    });
}

/**
 * Scroll to specific section
 */
function scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (section) {
        section.scrollIntoView({ behavior: 'smooth' });
        
        // Announce section to screen readers
        const announcement = document.createElement('div');
        announcement.setAttribute('aria-live', 'polite');
        announcement.setAttribute('aria-atomic', 'true');
        announcement.className = 'sr-only';
        announcement.textContent = `Navigated to ${sectionId} section`;
        document.body.appendChild(announcement);
        
        setTimeout(() => {
            document.body.removeChild(announcement);
        }, 1000);
    }
}

/**
 * Screen reader support enhancements
 */
function initScreenReaderSupport() {
    // Add ARIA labels to interactive elements
    const interactiveCards = document.querySelectorAll('.metric-card, .project-card, .testimonial-card');
    interactiveCards.forEach((card, index) => {
        card.setAttribute('role', 'article');
        card.setAttribute('tabindex', '0');
        
        if (card.classList.contains('metric-card')) {
            const number = card.querySelector('.metric-number').textContent;
            const label = card.querySelector('.metric-label').textContent;
            card.setAttribute('aria-label', `Achievement: ${number} ${label}`);
        }
        
        if (card.classList.contains('project-card')) {
            const title = card.querySelector('.project-title').textContent;
            card.setAttribute('aria-label', `Project: ${title}`);
        }
    });
    
    // Add skip navigation link
    const skipLink = document.createElement('a');
    skipLink.href = '#hero';
    skipLink.textContent = 'Skip to main content';
    skipLink.className = 'skip-link';
    skipLink.style.cssText = `
        position: absolute;
        top: -40px;
        left: 6px;
        background: #000;
        color: #fff;
        padding: 8px;
        text-decoration: none;
        border-radius: 4px;
        z-index: 1000;
    `;
    
    skipLink.addEventListener('focus', function() {
        this.style.top = '6px';
    });
    
    skipLink.addEventListener('blur', function() {
        this.style.top = '-40px';
    });
    
    document.body.insertBefore(skipLink, document.body.firstChild);
}

/**
 * Focus management
 */
function initFocusManagement() {
    const focusableElements = document.querySelectorAll(
        'a, button, input, select, textarea, [tabindex]:not([tabindex="-1"])'
    );
    
    focusableElements.forEach(element => {
        element.addEventListener('focus', function() {
            this.style.outline = '2px solid #10b981';
            this.style.outlineOffset = '2px';
            this.style.borderRadius = '4px';
        });
        
        element.addEventListener('blur', function() {
            this.style.outline = '';
            this.style.outlineOffset = '';
        });
    });
}

/**
 * High contrast mode support
 */
function initHighContrastSupport() {
    // Detect high contrast mode
    if (window.matchMedia('(prefers-contrast: high)').matches) {
        document.body.classList.add('high-contrast');
        
        // Enhanced contrast styles
        const style = document.createElement('style');
        style.textContent = `
            .high-contrast .metric-card,
            .high-contrast .project-card,
            .high-contrast .testimonial-card {
                border: 3px solid #000;
            }
            
            .high-contrast .quick-action {
                border: 2px solid #fff;
            }
            
            .high-contrast .tech-tag {
                border: 1px solid #000;
            }
        `;
        document.head.appendChild(style);
    }
}

/**
 * Performance optimizations
 */
function initPerformanceOptimizations() {
    // Debounced scroll handler
    let scrollTimeout;
    window.addEventListener('scroll', function() {
        if (scrollTimeout) {
            clearTimeout(scrollTimeout);
        }
        
        scrollTimeout = setTimeout(handleScroll, 16); // 60fps
    }, { passive: true });
    
    // Image lazy loading for future enhancements
    initLazyLoading();
    
    // Performance monitoring
    initPerformanceMonitoring();
}

/**
 * Debounced scroll handler
 */
function handleScroll() {
    const scrolled = window.pageYOffset;
    const sections = document.querySelectorAll('.section');
    
    // Update navigation if exists
    sections.forEach((section, index) => {
        const rect = section.getBoundingClientRect();
        if (rect.top <= 100 && rect.bottom >= 100) {
            // Section is in viewport
            console.log(`Current section: ${section.id}`);
        }
    });
}

/**
 * Lazy loading initialization
 */
function initLazyLoading() {
    if ('IntersectionObserver' in window) {
        const lazyImages = document.querySelectorAll('img[data-src]');
        
        const imageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        lazyImages.forEach(img => imageObserver.observe(img));
    }
}

/**
 * Performance monitoring
 */
function initPerformanceMonitoring() {
    // Monitor page load performance
    window.addEventListener('load', function() {
        if ('performance' in window) {
            const timing = performance.timing;
            const loadTime = timing.loadEventEnd - timing.navigationStart;
            
            console.log(`Portfolio loaded in ${loadTime}ms`);
            
            // Track performance metrics
            if (loadTime < 2000) {
                console.log('✅ Excellent load time');
            } else if (loadTime < 4000) {
                console.log('⚠️ Good load time');
            } else {
                console.log('❌ Slow load time - optimization needed');
            }
        }
    });
    
    // Monitor memory usage if available
    if ('memory' in performance) {
        setInterval(() => {
            const memInfo = performance.memory;
            const memUsage = Math.round(memInfo.usedJSHeapSize / 1048576); // MB
            
            if (memUsage > 50) {
                console.warn(`High memory usage: ${memUsage}MB`);
            }
        }, 30000); // Check every 30 seconds
    }
}

// Export functions for potential external use
window.PortfolioEnhancements = {
    initScrollAnimations,
    initInteractiveFeatures,
    initAccessibility,
    scrollToSection,
    highlightSimilarTechnologies
};

// Add CSS for enhanced animations and interactions
const enhancementStyles = document.createElement('style');
enhancementStyles.textContent = `
    /* Enhanced animations and transitions */
    .section-content {
        will-change: opacity, transform;
    }
    
    .animate-in {
        animation: fadeInUp 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
    }
    
    .keyboard-navigation *:focus {
        outline: 2px solid #10b981 !important;
        outline-offset: 2px !important;
    }
    
    .sr-only {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important;
        border: 0 !important;
    }
    
    .skip-link:focus {
        top: 6px !important;
    }
    
    /* Performance optimizations */
    .metric-card, .project-card, .testimonial-card, .achievement-badge {
        will-change: transform, box-shadow;
        backface-visibility: hidden;
        transform: translateZ(0);
    }
    
    /* Reduced motion support */
    @media (prefers-reduced-motion: reduce) {
        .section-content,
        .metric-card,
        .project-card,
        .testimonial-card,
        .achievement-badge {
            animation: none !important;
            transition: none !important;
        }
    }
`;

document.head.appendChild(enhancementStyles);

/**
 * Initialize navigation functionality
 */
function initNavigation() {
    const navToggle = document.querySelector('.nav-toggle');
    const navLinks = document.querySelector('.nav-links');
    const navLinkElements = document.querySelectorAll('.nav-link');
    
    // Mobile navigation toggle
    if (navToggle) {
        navToggle.addEventListener('click', function() {
            this.classList.toggle('active');
            navLinks.classList.toggle('active');
            
            // Update aria-expanded for accessibility
            const isExpanded = navLinks.classList.contains('active');
            this.setAttribute('aria-expanded', isExpanded);
        });
    }
    
    // Close mobile nav when clicking a link
    navLinkElements.forEach(link => {
        link.addEventListener('click', function() {
            if (navLinks.classList.contains('active')) {
                navToggle.classList.remove('active');
                navLinks.classList.remove('active');
                navToggle.setAttribute('aria-expanded', 'false');
            }
            
            // Add active class to current link
            navLinkElements.forEach(navLink => navLink.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Update active nav link on scroll
    const sections = document.querySelectorAll('.section[id]');
    const navObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const activeLink = document.querySelector(`.nav-link[href="#${entry.target.id}"]`);
                if (activeLink) {
                    navLinkElements.forEach(link => link.classList.remove('active'));
                    activeLink.classList.add('active');
                }
            }
        });
    }, {
        threshold: 0.3,
        rootMargin: '-50px 0px -50px 0px'
    });
    
    sections.forEach(section => navObserver.observe(section));
}

/**
 * Initialize testimonials carousel functionality
 */
function initTestimonialsCarousel() {
    const carousel = document.getElementById('testimonialCarousel');
    if (!carousel) return;

    const cards = document.querySelectorAll('.testimonial-card-carousel');
    const indicators = document.querySelectorAll('.testimonials-carousel-wrapper .carousel-indicators .indicator');
    const prevBtn = document.querySelector('.prev-btn-testimonials');
    const nextBtn = document.querySelector('.next-btn-testimonials');
    
    let currentSlide = 0;
    let autoPlayInterval;
    
    // Initialize carousel
    showTestimonialSlide(0);
    startTestimonialAutoPlay();

    // Navigation event listeners
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            const prevIndex = currentSlide > 0 ? currentSlide - 1 : cards.length - 1;
            navigateTestimonialSlide(prevIndex);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            const nextIndex = currentSlide < cards.length - 1 ? currentSlide + 1 : 0;
            navigateTestimonialSlide(nextIndex);
        });
    }

    // Indicator event listeners
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            navigateTestimonialSlide(index);
        });
    });
    
    // Pause on hover
    carousel.addEventListener('mouseenter', () => {
        clearInterval(autoPlayInterval);
    });
    
    carousel.addEventListener('mouseleave', () => {
        startTestimonialAutoPlay();
    });
    
    // Keyboard navigation for testimonials carousel
    document.addEventListener('keydown', (e) => {
        if (e.target.closest('.testimonials-carousel-wrapper')) {
            switch(e.key) {
                case 'ArrowLeft':
                    e.preventDefault();
                    const prevIndex = currentSlide > 0 ? currentSlide - 1 : cards.length - 1;
                    navigateTestimonialSlide(prevIndex);
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    const nextIndex = (currentSlide + 1) % cards.length;
                    navigateTestimonialSlide(nextIndex);
                    break;
            }
        }
    });

    function showTestimonialSlide(index) {
        cards.forEach((card, i) => {
            card.classList.toggle('active', i === index);
        });
        
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === index);
        });
        
        currentSlide = index;
    }
    
    function navigateTestimonialSlide(index) {
        // Handle circular navigation
        if (index < 0) index = cards.length - 1;
        if (index >= cards.length) index = 0;
        
        showTestimonialSlide(index);
        
        // Reset auto-play timer
        clearInterval(autoPlayInterval);
        startTestimonialAutoPlay();
    }
    
    function startTestimonialAutoPlay() {
        autoPlayInterval = setInterval(() => {
            const nextIndex = (currentSlide + 1) % cards.length;
            navigateTestimonialSlide(nextIndex);
        }, 6000); // 6 seconds for testimonials - circular auto-play
    }
}

/**
 * Calculate and display dynamic durations for current roles
 */
function calculateDurations() {
    const durationElements = document.querySelectorAll('[data-start-date]');
    
    durationElements.forEach(element => {
        const startDate = new Date(element.dataset.startDate);
        const endDate = element.dataset.endDate ? new Date(element.dataset.endDate) : new Date();
        
        // Calculate the difference in months
        const monthsDiff = (endDate.getFullYear() - startDate.getFullYear()) * 12 + 
                          (endDate.getMonth() - startDate.getMonth());
        
        // Convert to years with decimal precision
        const totalYears = monthsDiff / 12;
        
        // Format the duration string
        let durationText = '';
        if (totalYears >= 1) {
            // For 1+ years, show decimal format
            const roundedYears = Math.round(totalYears * 10) / 10;
            durationText = element.dataset.endDate ? 
                `(${roundedYears} years)` : 
                `(${roundedYears}+ years)`;
        } else {
            // For less than 1 year, round to nearest 0.1, minimum 0.5 for 4+ months
            let roundedYears = Math.round(totalYears * 10) / 10;
            if (totalYears >= 0.33 && roundedYears < 0.5) {
                roundedYears = 0.5; // Round 4-5 months to 0.5 years
            }
            durationText = `(${roundedYears} years)`;
        }
        
        // Update the element text
        const originalText = element.textContent.replace(/\([^)]*\)$/, '').trim();
        element.textContent = `${originalText} ${durationText}`;
    });
}

console.log('🎯 Portfolio JavaScript enhanced - Ready for executive evaluation!');