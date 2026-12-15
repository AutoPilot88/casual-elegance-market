import { createRouter, createWebHistory } from 'vue-router'
import { track } from './lib/analytics'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: () => import('./pages/HomePage.vue') },
    { path: '/catalog', name: 'catalog', component: () => import('./pages/CatalogPage.vue'), meta: { title: 'Категории' } },
    { path: '/category/:slug', name: 'category', component: () => import('./pages/CategoryPage.vue') },
    { path: '/product/:slug', name: 'product', component: () => import('./pages/ProductPage.vue') },
    { path: '/cart', name: 'cart', component: () => import('./pages/CartPage.vue'), meta: { title: 'Корзина' } },
    { path: '/checkout', name: 'checkout', component: () => import('./pages/CheckoutPage.vue'), meta: { title: 'Оформление', hideNav: true } },
    { path: '/order/:number', name: 'order-success', component: () => import('./pages/OrderSuccessPage.vue'), meta: { title: 'Заказ оформлен' } },
    { path: '/contacts', name: 'contacts', component: () => import('./pages/ContactsPage.vue'), meta: { title: 'Контакты' } },
    { path: '/agreement', name: 'agreement', component: () => import('./pages/TextPage.vue'), props: { slug: 'agreement' }, meta: { title: 'Пользовательское соглашение' } },
    { path: '/privacy', name: 'privacy', component: () => import('./pages/TextPage.vue'), props: { slug: 'privacy' }, meta: { title: 'Политика конфиденциальности' } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('./pages/NotFoundPage.vue') },
  ],
  scrollBehavior(to, from, saved) {
    if (saved) return new Promise((r) => setTimeout(() => r(saved), 150))
    return { top: 0 }
  },
})

router.afterEach((to) => {
  if (to.name !== 'product') track('page_view')
})
