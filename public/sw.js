// public/sw.js

self.addEventListener('push', function (event) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }

    const data = event.data ? event.data.json() : {};
    const title = data.title || '新消息';
    const options = {
        body: data.body || '点击查看',
        // icon: data.icon || '/favicon.ico',
        // badge: '/favicon.ico',
        data: data.data || {},
        vibrate: [200, 100, 200] // 手机震动模式
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    // 点击通知打开页面
    event.waitUntil(
        clients.matchAll({ type: 'window' }).then(function (clientList) {
            // 如果已经打开了，就聚焦
            for (var i = 0; i < clientList.length; i++) {
                var client = clientList[i];
                if (client.url == '/' && 'focus' in client)
                    return client.focus();
            }
            // 否则打开新窗口
            if (clients.openWindow) {
                return clients.openWindow('/');
            }
        })
    );
});
