<?php
/**
 * Generated from wp-auto-shared/words.json. Keep WordPress gettext literals.
 *
 * @package WPAutoConnector
 */

namespace WPAuto\Connector\Admin;

defined( 'ABSPATH' ) || exit;

/** Bilingual interface text only. */
final class Vocabulary {
	/**
	 * Look up a static label.
	 *
	 * @param string $name Label identifier.
	 * @return array{string,string}
	 * @throws \LogicException If a source label was removed.
	 */
	public static function pair( string $name ): array {
		switch ( $name ) {
			case 'connected':
				return array( __( 'Connected', 'wepuu-auto-connector' ), '已连接' );
			case 'clientId':
				return array( __( 'Client ID', 'wepuu-auto-connector' ), '客户端 ID' );
			case 'requestedPermissions':
				return array( __( 'Requested permissions', 'wepuu-auto-connector' ), '申请的权限' );
			case 'allow':
				return array( __( 'Allow access', 'wepuu-auto-connector' ), '允许访问' );
			case 'deny':
				return array( __( 'Deny', 'wepuu-auto-connector' ), '拒绝' );
			case 'awaiting_review':
				return array( __( 'Awaiting review', 'wepuu-auto-connector' ), '待审核' );
			case 'in_progress':
				return array( __( 'In progress', 'wepuu-auto-connector' ), '执行中' );
			case 'outcome_unknown':
				return array( __( 'Outcome unknown', 'wepuu-auto-connector' ), '结果未知' );
			case 'scheduled':
				return array( __( 'Scheduled', 'wepuu-auto-connector' ), '已排期' );
			case 'published':
				return array( __( 'Published', 'wepuu-auto-connector' ), '已发布' );
			case 'paused':
				return array( __( 'Paused', 'wepuu-auto-connector' ), '已暂停' );
			case 'blocked':
				return array( __( 'Blocked', 'wepuu-auto-connector' ), '已阻止' );
			case 'expired':
				return array( __( 'Expired', 'wepuu-auto-connector' ), '已过期' );
			case 'cancelled':
				return array( __( 'Cancelled', 'wepuu-auto-connector' ), '已取消' );
			case 'wordpress_connector':
				return array( __( 'WordPress connector', 'wepuu-auto-connector' ), 'WordPress 连接器' );
			case 'connect_ai_clients_directly_to_this_site':
				return array( __( 'Connect AI clients directly to this site using a WordPress Application Password. Platform pairing is optional.', 'wepuu-auto-connector' ), '使用 WordPress 应用程序密码，让 AI 客户端直连本站。你也可以选择配对平台。' );
			case 'direct_mcp_access':
				return array( __( 'Direct MCP access', 'wepuu-auto-connector' ), 'MCP 直连' );
			case 'use_this_endpoint_in_your_mcp_client':
				return array( __( 'Use this endpoint in your MCP client. WordPress checks access for each request.', 'wepuu-auto-connector' ), '在 MCP 客户端中填写下方端点。WordPress 会逐次检查请求权限。' );
			case 'endpoint_copied':
				return array( __( 'Endpoint copied', 'wepuu-auto-connector' ), '端点已复制' );
			case 'select_the_address_above_and_copy_it':
				return array( __( 'Select the address above and copy it manually.', 'wepuu-auto-connector' ), '请选中上方地址并手动复制。' );
			case 'environment_checks':
				return array( __( 'Environment checks', 'wepuu-auto-connector' ), '环境检查' );
			case 'platform_pairing':
				return array( __( 'Platform pairing', 'wepuu-auto-connector' ), '平台配对' );
			case 'could_not_save_settings_check_both_https':
				return array( __( 'Could not save settings. Check both HTTPS addresses and the tenant ID.', 'wepuu-auto-connector' ), '设置保存失败，请检查两个 HTTPS 地址和租户 ID。' );
			case 'could_not_start_pairing_check_the_connection':
				return array( __( 'Could not start pairing. Check the connection status before continuing.', 'wepuu-auto-connector' ), '无法启动配对，请先检查当前连接状态。' );
			case 'saving_enables_pairing_on_this_site_wordpress':
				return array( __( 'Saving enables pairing on this site. WordPress contacts the platform only after you choose Connect.', 'wepuu-auto-connector' ), '保存后仅在本站启用配对。点击“连接平台”后，WordPress 才会联系平台。' );
			case 'control_plane_origin':
				return array( __( 'Control-plane origin', 'wepuu-auto-connector' ), '控制台源地址' );
			case 'authorization_issuer':
				return array( __( 'Authorization issuer', 'wepuu-auto-connector' ), '授权签发方' );
			case 'tenant_id':
				return array( __( 'Tenant ID', 'wepuu-auto-connector' ), '租户 ID' );
			case 'enable_pairing_locally':
				return array( __( 'Enable pairing locally', 'wepuu-auto-connector' ), '在本站启用配对' );
			case 'ready_to_connect':
				return array( __( 'Ready to connect', 'wepuu-auto-connector' ), '待连接' );
			case 'pairing_pending':
				return array( __( 'Pairing pending', 'wepuu-auto-connector' ), '等待配对' );
			case 'suspended':
				return array( __( 'Suspended', 'wepuu-auto-connector' ), '已暂停' );
			case 'status':
				return array( __( 'Status', 'wepuu-auto-connector' ), '状态' );
			case 'control_plane':
				return array( __( 'Control plane', 'wepuu-auto-connector' ), '控制台' );
			case 'issuer':
				return array( __( 'Issuer', 'wepuu-auto-connector' ), '签发方' );
			case 'resource':
				return array( __( 'Resource', 'wepuu-auto-connector' ), '资源地址' );
			case 'connect_to_wepuu_platform':
				return array( __( 'Connect to WePuu Platform', 'wepuu-auto-connector' ), '连接平台' );
			case 'finish_pairing_in_the_platform_window_or':
				return array( __( 'Finish pairing in the platform window, or disconnect to cancel and start again.', 'wepuu-auto-connector' ), '请在平台窗口完成配对，或断开连接后重新开始。' );
			case 'verify_the_site_address_then_disconnect_and':
				return array( __( 'Verify the site address, then disconnect and pair again.', 'wepuu-auto-connector' ), '请核实站点地址，再断开连接并重新配对。' );
			case 'disconnect_and_remove_local_trust':
				return array( __( 'Disconnect and remove local trust', 'wepuu-auto-connector' ), '断开连接并移除本地信任' );
			case 'data_and_access':
				return array( __( 'Data and access', 'wepuu-auto-connector' ), '数据与访问权限' );
			case 'wepuu_platform_manages_connection_and_consent_metadata':
				return array( __( 'WePuu Platform manages connection and consent metadata only. WordPress content, MCP requests, tool inputs and results, passwords and Application Passwords stay off the platform.', 'wepuu-auto-connector' ), 'WePuu 平台仅管理连接和授权元数据。WordPress 内容、MCP 请求、工具输入与结果、密码及应用程序密码均不会发送到平台。' );
			case 'pairing_authorization_and_revocation_use_the_public':
				return array( __( 'Pairing, authorization and revocation use the public MCP address, site and opaque grant identifiers, approved scopes and temporary proofs. Access tokens contain no WordPress passwords or roles.', 'wepuu-auto-connector' ), '配对、授权和撤销使用公开的 MCP 地址、站点及不透明授权标识、已批准的权限范围和临时证明。访问令牌不包含 WordPress 密码或角色。' );
			case 'revoke_access_on_the_platform_and_disconnect':
				return array( __( 'Revoke access on the platform and disconnect here to remove local trust. Application Passwords work independently. Check your operator’s policies if using a different service.', 'wepuu-auto-connector' ), '请在平台撤销授权，并在此断开连接以移除本地信任。应用程序密码仍可独立使用。如使用其他服务，请先核对其政策。' );
			case 'wepuu_terms_of_service':
				return array( __( 'WePuu terms of service', 'wepuu-auto-connector' ), 'WePuu 服务条款' );
			case 'privacy_policy':
				return array( __( 'Privacy policy', 'wepuu-auto-connector' ), '隐私政策' );
			case 'available':
				return array( __( 'Available', 'wepuu-auto-connector' ), '可用' );
			case 'unavailable':
				return array( __( 'Unavailable', 'wepuu-auto-connector' ), '不可用' );
			case 'the_wordpress_abilities_api_is_unavailable_wordpress':
				return array( __( 'The WordPress Abilities API is unavailable. WordPress 6.9 or later is required.', 'wepuu-auto-connector' ), 'WordPress Abilities API 不可用，请使用 WordPress 6.9 或更高版本。' );
			case 'the_official_wordpress_mcp_adapter_is_unavailable':
				return array( __( 'The official WordPress MCP Adapter is unavailable. Install production Composer dependencies in the plugin build.', 'wepuu-auto-connector' ), '官方 MCP Adapter 不可用，请在构建插件时安装生产环境所需的 Composer 依赖。' );
			case 'the_loaded_mcp_adapter_version_is_incompatible':
				return array( __( 'The loaded MCP Adapter version is incompatible. WP-Auto currently supports Adapter 0.6.1 and later 0.6.x releases.', 'wepuu-auto-connector' ), 'MCP Adapter 版本不兼容，请使用 0.6.1 或更高的 0.6.x 版本。' );
			case 'the_wordpress_rest_api_is_unavailable_so':
				return array( __( 'The WordPress REST API is unavailable, so the direct MCP endpoint cannot be registered.', 'wepuu-auto-connector' ), 'WordPress REST API 不可用，无法注册 MCP 直连端点。' );
			case 'https_is_required_for_remote_mcp_connections':
				return array( __( 'HTTPS is required for remote MCP connections. Use HTTP only for local development.', 'wepuu-auto-connector' ), '远程 MCP 连接需要 HTTPS。HTTP 仅限本地开发。' );
			case 'approve_wepuu_access':
				return array( __( 'Approve WePuu access', 'wepuu-auto-connector' ), '确认 WePuu 访问授权' );
			case 'check_the_client_id_and_requested_permissions':
				return array( __( 'Check the client ID and requested permissions before allowing access through your WordPress account.', 'wepuu-auto-connector' ), '请核对客户端 ID 和申请的权限，再决定是否允许其通过你的 WordPress 账户访问本站。' );
			case 'request_publication_scheduling_and_public_updates_for':
				return array( __( 'Request publication, scheduling and public updates for review', 'wepuu-auto-connector' ), '提交发布、排期及公开更新请求以供审核' );
			case 'sign_in_on_the_wordpress_page_then':
				return array( __( 'Sign in on the WordPress page, then check your session here. You can also confirm on that page.', 'wepuu-auto-connector' ), '请在 WordPress 专页登录，再返回此卡片检查登录状态。也可以直接在专页确认。' );
			case 'the_browser_blocked_session_access_complete_this':
				return array( __( 'The browser blocked session access. Complete this request on the WordPress page.', 'wepuu-auto-connector' ), '浏览器未允许访问站点会话。请在 WordPress 专页完成同一请求。' );
			case 'check_sign_in_status':
				return array( __( 'Check sign-in status', 'wepuu-auto-connector' ), '检查登录状态' );
			case 'publish_now':
				return array( __( 'Publish now', 'wepuu-auto-connector' ), '立即发布' );
			case 'update_published_post':
				return array( __( 'Update published post', 'wepuu-auto-connector' ), '更新已发布文章' );
			case 'schedule_publication':
				return array( __( 'Schedule publication', 'wepuu-auto-connector' ), '定时发布' );
			case 'title':
				return array( __( 'Title', 'wepuu-auto-connector' ), '标题' );
			case 'content':
				return array( __( 'Content', 'wepuu-auto-connector' ), '正文' );
			case 'excerpt':
				return array( __( 'Excerpt', 'wepuu-auto-connector' ), '摘要' );
			case 'featured_image_id':
				return array( __( 'Featured image ID', 'wepuu-auto-connector' ), '特色图片 ID' );
			case 'seo_title':
				return array( __( 'SEO title', 'wepuu-auto-connector' ), 'SEO 标题' );
			case 'seo_description':
				return array( __( 'SEO description', 'wepuu-auto-connector' ), 'SEO 描述' );
			case 'category_and_tag_ids':
				return array( __( 'Category and tag IDs', 'wepuu-auto-connector' ), '分类和标签 ID' );
			case 'proposed_replacement':
				return array( __( 'Proposed replacement', 'wepuu-auto-connector' ), '拟替换内容' );
			case 'confirm_this_public_change':
				return array( __( 'Confirm this public change', 'wepuu-auto-connector' ), '确认本次公开变更' );
			case 'cancel':
				return array( __( 'Cancel', 'wepuu-auto-connector' ), '取消' );
			case 'mcp:read':
				return array( __( 'Read site information and accessible content', 'wepuu-auto-connector' ), '读取站点信息及有权访问的内容' );
			case 'mcp:content.write':
				return array( __( 'Create and edit post and page drafts', 'wepuu-auto-connector' ), '创建和编辑文章及页面草稿' );
			case 'mcp:media.write':
				return array( __( 'Import, upload and update media', 'wepuu-auto-connector' ), '导入、上传和更新媒体' );
			case 'mcp:taxonomy.write':
				return array( __( 'Create and assign categories and tags', 'wepuu-auto-connector' ), '创建和分配分类及标签' );
			case 'mcp:seo.write':
				return array( __( 'Edit SEO fields on drafts', 'wepuu-auto-connector' ), '编辑草稿的 SEO 字段' );
			default:
				throw new \LogicException( 'unknown_ui_label' );
		}
	}
}
