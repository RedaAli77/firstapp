import './bootstrap';

window.Echo.private('course.2')
    .subscribed(() => {
        console.log('✅ Subscribed to private-course.2');
    })
    .error((error) => {
        console.error('❌ Channel subscription error:', error);
    })
    .listen('.course.message.sent', (event) => {
        console.log('📩 Realtime message received:', event);
    });

console.log('Trying to subscribe to private-course.2...');