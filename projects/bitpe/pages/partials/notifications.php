<?php
// Notification Widget - Include this in pages where you want to show notifications
if (!isset($_SESSION['username'])) {
    return; // Don't show notifications for non-logged-in users
}

require_once dirname(__DIR__, 2) . '/core.php';
// Use a local name so the including page's $db (Database wrapper) is not clobbered
$notifDb = $dataManager->getConnection();

// Get unread notification count
$stmt = $notifDb->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE username = ? AND is_read = FALSE");
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$unread_count = $stmt->get_result()->fetch_assoc()['unread_count'];

// Get recent notifications (last 5)
$stmt = $notifDb->prepare("SELECT id, title, message, type, related_type, is_read, created_at 
                      FROM notifications WHERE username = ? 
                      ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$recent_notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Helper function for time ago
function timeAgoShort($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return 'now';
    if ($time < 3600) return floor($time / 60) . 'm';
    if ($time < 86400) return floor($time / 3600) . 'h';
    if ($time < 2592000) return floor($time / 86400) . 'd';
    return floor($time / 2592000) . 'mo';
}
?>

<!-- Notification Widget -->
<div class="notification-widget" id="notificationWidget">
  <!-- Notification Bell -->
  <div class="notification-bell" onclick="toggleNotifications()">
    <i class="fas fa-bell"></i>
    <?php if ($unread_count > 0): ?>
      <span class="notification-badge"><?php echo min($unread_count, 99); ?><?php echo $unread_count > 99 ? '+' : ''; ?></span>
    <?php endif; ?>
  </div>
  
  <!-- Notification Dropdown -->
  <div class="notification-dropdown" id="notificationDropdown">
    <div class="notification-header">
      <h4>Notifications</h4>
      <?php if ($unread_count > 0): ?>
        <button class="mark-all-read-btn" onclick="markAllRead()">Mark all read</button>
      <?php endif; ?>
    </div>
    
    <div class="notification-list" id="notificationList">
      <?php if (empty($recent_notifications)): ?>
        <div class="no-notifications">
          <i class="fas fa-bell-slash"></i>
          <p>No notifications yet</p>
        </div>
      <?php else: ?>
        <?php foreach ($recent_notifications as $notification): ?>
          <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?> notification-<?php echo $notification['type']; ?>" 
               data-id="<?php echo $notification['id']; ?>">
            <div class="notification-icon">
              <?php
              $icons = [
                'info' => 'fa-info-circle',
                'success' => 'fa-check-circle',
                'warning' => 'fa-exclamation-triangle',
                'error' => 'fa-times-circle'
              ];
              ?>
              <i class="fas <?php echo $icons[$notification['type']]; ?>"></i>
            </div>
            <div class="notification-content">
              <h5><?php echo htmlspecialchars($notification['title']); ?></h5>
              <p><?php echo strlen($notification['message']) > 80 ? substr(htmlspecialchars($notification['message']), 0, 80) . '...' : htmlspecialchars($notification['message']); ?></p>
              <span class="notification-time"><?php echo timeAgoShort($notification['created_at']); ?></span>
            </div>
            <?php if (!$notification['is_read']): ?>
              <div class="notification-actions">
                <button onclick="markRead(<?php echo $notification['id']; ?>)" title="Mark as read">
                  <i class="fas fa-check"></i>
                </button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    
    <?php if (!empty($recent_notifications)): ?>
      <div class="notification-footer">
        <a href="notifications.php" class="view-all-link">View All Notifications</a>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Notification Widget Styles -->
<style>
.notification-widget {
  position: relative;
  display: inline-block;
}

.notification-bell {
  position: relative;
  cursor: pointer;
  padding: 10px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  transition: all 0.3s ease;
  color: white;
}

.notification-bell:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: scale(1.05);
}

.notification-bell i {
  font-size: 1.2rem;
}

.notification-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background: #ff4444;
  color: white;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  font-weight: bold;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { transform: scale(1); }
  50% { transform: scale(1.1); }
  100% { transform: scale(1); }
}

.notification-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  width: 350px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  border: 1px solid rgba(0, 0, 0, 0.1);
  display: none;
  z-index: 1000;
  max-height: 500px;
  overflow: hidden;
}

.notification-dropdown.show {
  display: block;
  animation: slideDown 0.3s ease;
}

@keyframes slideDown {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}

.notification-header {
  padding: 15px 20px;
  border-bottom: 1px solid #eee;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: var(--gradient-primary);
  color: white;
  border-radius: 12px 12px 0 0;
}

.notification-header h4 {
  margin: 0;
  font-size: 1.1rem;
  font-weight: 600;
}

.mark-all-read-btn {
  background: rgba(255, 255, 255, 0.2);
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.3);
  padding: 5px 10px;
  border-radius: 15px;
  font-size: 0.8rem;
  cursor: pointer;
  transition: all 0.3s ease;
}

.mark-all-read-btn:hover {
  background: rgba(255, 255, 255, 0.3);
}

.notification-list {
  max-height: 350px;
  overflow-y: auto;
}

.notification-item {
  display: flex;
  align-items: flex-start;
  padding: 15px 20px;
  border-bottom: 1px solid #f0f0f0;
  transition: all 0.3s ease;
  cursor: pointer;
}

.notification-item:hover {
  background: #f8f9fa;
}

.notification-item.unread {
  background: #fff8f0;
  border-left: 4px solid var(--accent-color);
}

.notification-item:last-child {
  border-bottom: none;
}

.notification-icon {
  margin-right: 12px;
  margin-top: 2px;
  flex-shrink: 0;
}

.notification-success .notification-icon { color: #28a745; }
.notification-error .notification-icon { color: #dc3545; }
.notification-warning .notification-icon { color: #ffc107; }
.notification-info .notification-icon { color: #17a2b8; }

.notification-content {
  flex: 1;
  min-width: 0;
}

.notification-content h5 {
  margin: 0 0 5px 0;
  font-size: 0.9rem;
  font-weight: 600;
  color: #333;
  line-height: 1.2;
}

.notification-content p {
  margin: 0 0 5px 0;
  font-size: 0.8rem;
  color: #666;
  line-height: 1.3;
  word-wrap: break-word;
}

.notification-time {
  font-size: 0.7rem;
  color: #999;
}

.notification-actions {
  margin-left: 10px;
  flex-shrink: 0;
}

.notification-actions button {
  background: none;
  border: none;
  color: #999;
  cursor: pointer;
  padding: 5px;
  border-radius: 50%;
  transition: all 0.3s ease;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.notification-actions button:hover {
  background: #e0e0e0;
  color: #333;
}

.no-notifications {
  text-align: center;
  padding: 40px 20px;
  color: #999;
}

.no-notifications i {
  font-size: 2rem;
  margin-bottom: 10px;
  display: block;
}

.notification-footer {
  padding: 12px 20px;
  border-top: 1px solid #eee;
  text-align: center;
  background: #f8f9fa;
  border-radius: 0 0 12px 12px;
}

.view-all-link {
  color: var(--primary-color);
  text-decoration: none;
  font-weight: 600;
  font-size: 0.9rem;
  transition: color 0.3s ease;
}

.view-all-link:hover {
  color: var(--accent-color);
}

/* Mobile responsive */
@media (max-width: 768px) {
  .notification-dropdown {
    width: 300px;
    right: -100px;
  }
}

@media (max-width: 480px) {
  .notification-dropdown {
    width: 280px;
    right: -120px;
  }
  
  .notification-item {
    padding: 12px 15px;
  }
}
</style>

<!-- Notification Widget JavaScript -->
<script>
// Notification functions
function toggleNotifications() {
  const dropdown = document.getElementById('notificationDropdown');
  const isVisible = dropdown.classList.contains('show');
  
  if (isVisible) {
    dropdown.classList.remove('show');
  } else {
    dropdown.classList.add('show');
    // Mark dropdown notifications as read when opened
    setTimeout(autoMarkVisibleRead, 1000);
  }
}

function markRead(notificationId) {
  fetch('../../php/api/notifications.php?action=mark_read', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      notification_id: notificationId,
      csrf_token: '<?php echo $_SESSION['csrf_token'] ?? ''; ?>'
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      const notificationItem = document.querySelector(`[data-id="${notificationId}"]`);
      if (notificationItem) {
        notificationItem.classList.remove('unread');
        notificationItem.classList.add('read');
        const actionBtn = notificationItem.querySelector('.notification-actions');
        if (actionBtn) actionBtn.remove();
      }
      updateNotificationBadge();
    }
  })
  .catch(error => console.error('Error marking notification as read:', error));
}

function markAllRead() {
  fetch('../../php/api/notifications.php?action=mark_all_read', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      csrf_token: '<?php echo $_SESSION['csrf_token'] ?? ''; ?>'
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // Update UI
      document.querySelectorAll('.notification-item.unread').forEach(item => {
        item.classList.remove('unread');
        item.classList.add('read');
        const actionBtn = item.querySelector('.notification-actions');
        if (actionBtn) actionBtn.remove();
      });
      
      // Hide mark all read button
      const markAllBtn = document.querySelector('.mark-all-read-btn');
      if (markAllBtn) markAllBtn.style.display = 'none';
      
      updateNotificationBadge();
    }
  })
  .catch(error => console.error('Error marking all notifications as read:', error));
}

function updateNotificationBadge() {
  fetch('../../php/api/notifications.php?action=unread_count')
  .then(response => response.json())
  .then(data => {
    const badge = document.querySelector('.notification-badge');
    if (data.unread_count > 0) {
      if (badge) {
        badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
      } else {
        // Create badge if it doesn't exist
        const bell = document.querySelector('.notification-bell');
        const newBadge = document.createElement('span');
        newBadge.className = 'notification-badge';
        newBadge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
        bell.appendChild(newBadge);
      }
    } else {
      if (badge) badge.remove();
    }
  })
  .catch(error => console.error('Error updating notification badge:', error));
}

function autoMarkVisibleRead() {
  const unreadItems = document.querySelectorAll('.notification-item.unread');
  unreadItems.forEach(item => {
    const notificationId = item.getAttribute('data-id');
    markRead(notificationId);
  });
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
  const widget = document.getElementById('notificationWidget');
  const dropdown = document.getElementById('notificationDropdown');
  
  if (!widget.contains(event.target) && dropdown.classList.contains('show')) {
    dropdown.classList.remove('show');
  }
});

// Refresh notifications periodically
setInterval(updateNotificationBadge, 30000); // Every 30 seconds
</script>