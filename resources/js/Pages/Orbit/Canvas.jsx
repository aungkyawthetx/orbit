import { Head, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';

// Constants
const RING_RADII = { 1: 160, 2: 260, 3: 360 };
const CENTER     = { x: 500, y: 400 };

// Helpers
function polarToCartesian(angleDeg, radius) {
    const rad = (angleDeg - 90) * (Math.PI / 180);
    return {
        x: CENTER.x + radius * Math.cos(rad),
        y: CENTER.y + radius * Math.sin(rad),
    };
}

function ringColor(level) {
    return {
        1: '#7c3aed',
        2: '#4f46e5',
        3: '#1e3a5f',
    }[level] ?? '#1e3a5f';
}

function formatMessageTime(value) {
    if (!value) return '';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';

    return new Intl.DateTimeFormat(undefined, {
        hour: 'numeric',
        minute: '2-digit',
    }).format(date);
}

function distributeOrbitNodes(nodes) {
    const ringOffsets = { 1: 210, 2: 30, 3: 150 };
    const grouped = nodes.reduce((groups, node) => {
        const level = node.ring_level ?? 3;
        groups[level] = groups[level] ?? [];
        groups[level].push(node);
        return groups;
    }, {});

    return Object.entries(grouped).flatMap(([level, ringNodes]) => {
        const sortedNodes = [...ringNodes].sort((a, b) => {
            if (a.display_name !== b.display_name) {
                return a.display_name.localeCompare(b.display_name);
            }

            return a.friend_id.localeCompare(b.friend_id);
        });

        const step = 360 / sortedNodes.length;
        const offset = ringOffsets[level] ?? 0;

        return sortedNodes.map((node, index) => ({
            ...node,
            angle_position: (offset + (index * step)) % 360,
        }));
    });
}

function FriendSidebar({ orbitNodes, activeNode, onSelect }) {
    const sortedNodes = [...orbitNodes].sort((a, b) => {
        if (a.ring_level !== b.ring_level) return a.ring_level - b.ring_level;
        return a.display_name.localeCompare(b.display_name);
    });

    return (
        <aside
            style={{
                position: 'fixed',
                left: '0',
                top: '0',
                bottom: '0',
                width: '72px',
                height: '100vh',
                padding: '1rem 0.45rem',
                borderRadius: '0',
                border: '1px solid rgba(124, 58, 237, 0.16)',
                background: 'rgba(9, 8, 24, 0.72)',
                backdropFilter: 'blur(18px)',
                boxShadow: '0 20px 60px rgba(0, 0, 0, 0.28)',
                zIndex: 9,
                display: 'flex',
                flexDirection: 'column',
            }}
        >
            <div style={{ color: '#e2e8f0', fontSize: '9px', fontWeight: '700', letterSpacing: '0.12em', textTransform: 'uppercase', marginBottom: '0.75rem', textAlign: 'center' }}>
                Friends
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px', overflowY: 'auto', flex: 1, paddingRight: '1px' }}>
                {sortedNodes.map((node) => {
                    const active = activeNode?.friend_id === node.friend_id;
                    const color = ringColor(node.ring_level);

                    return (
                        <button
                            key={node.friend_id}
                            onClick={() => onSelect(node)}
                            style={{
                                width: '100%',
                                border: 'none',
                                background: active ? 'rgba(124, 58, 237, 0.14)' : 'rgba(255, 255, 255, 0.03)',
                                borderRadius: '14px',
                                padding: '7px 4px',
                                cursor: 'pointer',
                                color: 'inherit',
                                display: 'flex',
                                flexDirection: 'column',
                                alignItems: 'center',
                                gap: '0',
                                transition: 'transform 160ms ease, background 160ms ease, border-color 160ms ease',
                                borderLeft: `2px solid ${active ? color : 'transparent'}`,
                            }}
                            title={node.display_name}
                        >
                            <div style={{
                                width: '24px',
                                height: '24px',
                                borderRadius: '50%',
                                overflow: 'hidden',
                                background: color,
                                border: `1px solid ${active ? 'rgba(255,255,255,0.24)' : 'rgba(255,255,255,0.08)'}`,
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                boxShadow: active ? `0 0 0 3px rgba(124, 58, 237, 0.12)` : 'none',
                            }}>
                                {node.avatar_url ? (
                                    <img
                                        src={node.avatar_url}
                                        alt={node.display_name}
                                        style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                                    />
                                ) : (
                                    <span style={{ color: 'white', fontSize: '10px', fontWeight: '700' }}>
                                        {node.display_name.charAt(0).toUpperCase()}
                                    </span>
                                )}
                            </div>
                        </button>
                    );
                })}
            </div>
        </aside>
    );
}

function ChatDrawer({
    node,
    messages,
    loading,
    error,
    draft,
    sending,
    currentUserId,
    onDraftChange,
    onClose,
    onSend,
}) {
    return (
        <aside
            style={{
                position: 'fixed',
                top: '0',
                right: '0',
                bottom: '0',
                width: '360px',
                background: 'rgba(9, 8, 24, 0.92)',
                backdropFilter: 'blur(18px)',
                borderLeft: '1px solid rgba(124, 58, 237, 0.16)',
                boxShadow: '-20px 0 60px rgba(0, 0, 0, 0.28)',
                zIndex: 12,
                display: 'flex',
                flexDirection: 'column',
            }}
        >
            <div
                style={{
                    padding: '1rem',
                    borderBottom: '1px solid rgba(255,255,255,0.06)',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    gap: '12px',
                }}
            >
                <div style={{ display: 'flex', alignItems: 'center', gap: '10px', minWidth: 0 }}>
                    <div
                        style={{
                            width: '40px',
                            height: '40px',
                            borderRadius: '50%',
                            overflow: 'hidden',
                            background: ringColor(node.ring_level),
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            color: 'white',
                            fontWeight: '700',
                            flexShrink: 0,
                        }}
                    >
                        {node.avatar_url ? (
                            <img
                                src={node.avatar_url}
                                alt={node.display_name}
                                style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                            />
                        ) : (
                            node.display_name.charAt(0).toUpperCase()
                        )}
                    </div>
                    <div style={{ minWidth: 0 }}>
                        <div
                            style={{
                                color: '#e2e8f0',
                                fontSize: '14px',
                                fontWeight: '700',
                                whiteSpace: 'nowrap',
                                overflow: 'hidden',
                                textOverflow: 'ellipsis',
                            }}
                        >
                            {node.display_name}
                        </div>
                        <div style={{ color: '#7c3aed', fontSize: '11px' }}>
                            @{node.username}
                        </div>
                    </div>
                </div>

                <button
                    onClick={onClose}
                    style={{
                        background: 'none',
                        border: 'none',
                        color: '#94a3b8',
                        fontSize: '18px',
                        cursor: 'pointer',
                        flexShrink: 0,
                    }}
                >
                    X
                </button>
            </div>

            <div
                style={{
                    flex: 1,
                    overflowY: 'auto',
                    padding: '1rem',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '10px',
                }}
            >
                {error && (
                    <div style={{ color: '#fca5a5', fontSize: '12px' }}>{error}</div>
                )}

                {loading && (
                    <>
                        <div style={{ height: '42px', width: '72%', borderRadius: '16px', background: 'rgba(255,255,255,0.06)' }} />
                        <div style={{ height: '42px', width: '58%', borderRadius: '16px', background: 'rgba(124,58,237,0.12)', alignSelf: 'flex-end' }} />
                        <div style={{ height: '42px', width: '68%', borderRadius: '16px', background: 'rgba(255,255,255,0.06)' }} />
                    </>
                )}

                {!loading && messages.length === 0 && !error && (
                    <div
                        style={{
                            margin: 'auto',
                            textAlign: 'center',
                            color: '#64748b',
                            fontSize: '12px',
                            maxWidth: '220px',
                        }}
                    >
                        No messages yet. Start the conversation.
                    </div>
                )}

                {!loading && messages.map((message) => {
                    const isMine = message.sender_id === currentUserId;

                    return (
                        <div
                            key={message.id}
                            style={{
                                display: 'flex',
                                justifyContent: isMine ? 'flex-end' : 'flex-start',
                            }}
                        >
                            <div
                                style={{
                                    maxWidth: '78%',
                                    padding: '10px 12px',
                                    borderRadius: isMine ? '16px 16px 6px 16px' : '16px 16px 16px 6px',
                                    background: isMine
                                        ? 'linear-gradient(135deg, #7c3aed, #4f46e5)'
                                        : 'rgba(255,255,255,0.06)',
                                    color: 'white',
                                    boxShadow: isMine ? '0 12px 30px rgba(79, 70, 229, 0.24)' : 'none',
                                }}
                            >
                                <div style={{ fontSize: '13px', lineHeight: 1.5 }}>
                                    {message.content}
                                </div>
                                <div
                                    style={{
                                        marginTop: '6px',
                                        fontSize: '10px',
                                        color: isMine ? 'rgba(255,255,255,0.75)' : '#64748b',
                                        textAlign: 'right',
                                    }}
                                >
                                    {formatMessageTime(message.sent_at)}
                                </div>
                            </div>
                        </div>
                    );
                })}
            </div>

            <form
                onSubmit={onSend}
                style={{
                    padding: '1rem',
                    borderTop: '1px solid rgba(255,255,255,0.06)',
                    display: 'flex',
                    gap: '8px',
                }}
            >
                <textarea
                    value={draft}
                    onChange={(e) => onDraftChange(e.target.value)}
                    placeholder={`Message ${node.display_name}...`}
                    rows={2}
                    style={{
                        flex: 1,
                        resize: 'none',
                        borderRadius: '14px',
                        border: '1px solid rgba(255,255,255,0.08)',
                        background: 'rgba(255,255,255,0.04)',
                        color: 'white',
                        padding: '10px 12px',
                        outline: 'none',
                        fontSize: '13px',
                    }}
                />
                <button
                    type="submit"
                    disabled={sending || !draft.trim()}
                    style={{
                        border: 'none',
                        borderRadius: '14px',
                        padding: '0 16px',
                        background: sending || !draft.trim()
                            ? 'rgba(124,58,237,0.35)'
                            : 'linear-gradient(135deg, #7c3aed, #4f46e5)',
                        color: 'white',
                        fontWeight: '700',
                        cursor: sending || !draft.trim() ? 'not-allowed' : 'pointer',
                    }}
                >
                    Send
                </button>
            </form>
        </aside>
    );
}

// Friend Node
function FriendNode({ node, onClick }) {
    const baseSize = 28 * node.node_scale;
    const color    = ringColor(node.ring_level);
    const radius   = RING_RADII[node.ring_level];

    // Each ring rotates at a different speed
    const duration = { 1: 30, 2: 50, 3: 80 }[node.ring_level];
    const direction = { 1: 1, 2: -1, 3: 1 }[node.ring_level];

    // Convert initial angle to radians for offset
    const initialAngle = (node.angle_position - 90) * (Math.PI / 180);

    return (
        <motion.g
            style={{
                cursor: 'pointer',
                transformBox: 'view-box',
                transformOrigin: '50% 50%',
                willChange: 'transform',
            }}
            animate={{ rotate: 360 * direction }}
            transition={{
                duration,
                repeat: Infinity,
                ease: 'linear',
                delay: -(node.angle_position / 360) * duration,
            }}
            onClick={() => onClick(node)}
        >
            {/* Connector line rotates with the node so it always stays attached */}
            <line
                x1={CENTER.x}
                y1={CENTER.y}
                x2={CENTER.x + radius * Math.cos(initialAngle)}
                y2={CENTER.y + radius * Math.sin(initialAngle)}
                stroke="rgba(124,58,237,0.1)"
                strokeWidth="1"
            />

            {/* Counter-rotate the node content so text stays upright */}
            <motion.g
                style={{
                    transformBox: 'fill-box',
                    transformOrigin: 'center',
                    willChange: 'transform',
                }}
                animate={{ rotate: -360 * direction }}
                transition={{
                    duration,
                    repeat: Infinity,
                    ease: 'linear',
                    delay: -(node.angle_position / 360) * duration,
                }}
            >
                {/* Glow ring */}
                <motion.circle
                    cx={CENTER.x + radius * Math.cos(initialAngle)}
                    cy={CENTER.y + radius * Math.sin(initialAngle)}
                    r={baseSize + 8}
                    fill="none"
                    stroke={color}
                    strokeWidth="1"
                    opacity="0.3"
                    animate={{ r: [baseSize + 6, baseSize + 12, baseSize + 6] }}
                    transition={{ duration: 3, repeat: Infinity, ease: 'easeInOut' }}
                />

                {/* Main node circle */}
                <motion.circle
                    cx={CENTER.x + radius * Math.cos(initialAngle)}
                    cy={CENTER.y + radius * Math.sin(initialAngle)}
                    r={baseSize}
                    fill={color}
                    opacity="0.85"
                    whileHover={{ scale: 1.2, opacity: 1 }}
                />

                {/* Avatar initial */}
                <text
                    x={CENTER.x + radius * Math.cos(initialAngle)}
                    y={CENTER.y + radius * Math.sin(initialAngle) + 1}
                    textAnchor="middle"
                    dominantBaseline="middle"
                    fill="white"
                    fontSize={baseSize * 0.7}
                    fontWeight="600"
                    style={{ pointerEvents: 'none', userSelect: 'none' }}
                >
                    {node.display_name.charAt(0).toUpperCase()}
                </text>

                {/* Name label */}
                <text
                    x={CENTER.x + radius * Math.cos(initialAngle)}
                    y={CENTER.y + radius * Math.sin(initialAngle) + baseSize + 16}
                    textAnchor="middle"
                    fill="#94a3b8"
                    fontSize="11"
                    style={{ pointerEvents: 'none', userSelect: 'none' }}
                >
                    {node.display_name}
                </text>
            </motion.g>
        </motion.g>
    );
}

// Friend Panel
function FriendPanel({ node, data, loading, error, onClose, onOpenChat }) {
    return (
        <motion.div
            initial={{ opacity: 0, x: 40 }}
            animate={{ opacity: 1, x: 0 }}
            exit={{ opacity: 0, x: 40 }}
            transition={{ duration: 0.3 }}
            style={{
                position: 'absolute',
                top: '50%',
                right: '2rem',
                transform: 'translateY(-50%)',
                width: '280px',
                background: 'rgba(15, 10, 40, 0.85)',
                backdropFilter: 'blur(16px)',
                border: '1px solid rgba(124, 58, 237, 0.3)',
                borderRadius: '16px',
                padding: '1.5rem',
                color: 'white',
                zIndex: 10,
            }}
        >
            {/* Close button */}
            <button
                onClick={onClose}
                style={{
                    position: 'absolute',
                    top: '12px',
                    right: '12px',
                    background: 'none',
                    border: 'none',
                    color: '#94a3b8',
                    fontSize: '18px',
                    cursor: 'pointer',
                }}
            >
                ✕
            </button>

            {/* Avatar */}
            <div style={{
                width: '56px',
                height: '56px',
                borderRadius: '50%',
                background: ringColor(node.ring_level),
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontSize: '22px',
                fontWeight: '700',
                marginBottom: '0.75rem',
            }}>
                {node.display_name.charAt(0).toUpperCase()}
            </div>

            <h2 style={{ fontSize: '18px', fontWeight: '700', marginBottom: '4px' }}>
                {node.display_name}
            </h2>
            <p style={{ fontSize: '12px', color: '#7c3aed', marginBottom: '4px' }}>
                @{node.username}
            </p>

            {error && (
                <p style={{ fontSize: '12px', color: '#fca5a5', marginTop: '1rem' }}>
                    {error}
                </p>
            )}

            {loading && !error && (
                <div style={{ marginTop: '1rem' }}>
                    <p style={{ fontSize: '12px', color: '#94a3b8', marginBottom: '0.75rem' }}>
                        Loading details...
                    </p>
                    <div style={{ height: '6px', borderRadius: '3px', background: 'rgba(255,255,255,0.08)', marginBottom: '0.6rem' }} />
                    <div style={{ height: '56px', borderRadius: '10px', background: 'rgba(255,255,255,0.05)', marginBottom: '0.5rem' }} />
                    <div style={{ height: '56px', borderRadius: '10px', background: 'rgba(255,255,255,0.05)' }} />
                </div>
            )}

            {data && !loading && !error && (
                <>
                    <p style={{ fontSize: '12px', color: '#94a3b8', marginBottom: '1rem' }}>
                        {data.friend.bio || 'No bio yet.'}
                    </p>

                    {/* Gravity score */}
                    <div style={{ marginBottom: '1rem' }}>
                        <div style={{ fontSize: '11px', color: '#64748b', marginBottom: '4px' }}>
                            Gravity Score
                        </div>
                        <div style={{
                            height: '6px',
                            background: 'rgba(255,255,255,0.1)',
                            borderRadius: '3px',
                            overflow: 'hidden',
                        }}>
                            <motion.div
                                initial={{ width: 0 }}
                                animate={{ width: `${(data.gravity_score * 100).toFixed(0)}%` }}
                                transition={{ duration: 0.8, ease: 'easeOut' }}
                                style={{
                                    height: '100%',
                                    background: 'linear-gradient(90deg, #7c3aed, #4f46e5)',
                                    borderRadius: '3px',
                                }}
                            />
                        </div>
                        <div style={{ fontSize: '11px', color: '#64748b', marginTop: '4px' }}>
                            Ring {data.ring_level} — {(data.gravity_score * 100).toFixed(0)}% bond strength
                        </div>
                    </div>

                    {/* Memories */}
                    <div style={{ fontSize: '12px', color: '#64748b', marginBottom: '8px' }}>
                        Recent Memories ({data.memories.length})
                    </div>
                    {data.memories.length === 0 ? (
                        <p style={{ fontSize: '12px', color: '#475569' }}>No memories yet.</p>
                    ) : (
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                            {data.memories.map((memory) => (
                                <div key={memory.id} style={{
                                    background: 'rgba(255,255,255,0.05)',
                                    borderRadius: '8px',
                                    padding: '8px 10px',
                                    fontSize: '12px',
                                    color: '#cbd5e1',
                                }}>
                                    <span style={{
                                        fontSize: '10px',
                                        color: '#7c3aed',
                                        textTransform: 'uppercase',
                                        marginRight: '6px',
                                    }}>
                                        {memory.type}
                                    </span>
                                    {memory.caption || 'No caption'}
                                </div>
                            ))}
                        </div>
                    )}

                    {/* Message button */}
                    <button
                        onClick={() => onOpenChat(node)}
                        style={{
                            marginTop: '1rem',
                            width: '100%',
                            padding: '10px',
                            background: 'linear-gradient(135deg, #7c3aed, #4f46e5)',
                            border: 'none',
                            borderRadius: '10px',
                            color: 'white',
                            fontSize: '13px',
                            fontWeight: '600',
                            cursor: 'pointer',
                        }}
                    >
                        Send Message
                    </button>
                </>
            )}
        </motion.div>
    );
}

// Main Canvas
export default function Canvas({ currentUser, orbitNodes }) {
    const positionedOrbitNodes = useMemo(
        () => distributeOrbitNodes(orbitNodes),
        [orbitNodes],
    );

    const [selectedNode, setSelectedNode] = useState(null);
    const [nodeData, setNodeData]         = useState(null);
    const [loading, setLoading]           = useState(false);
    const [error, setError]               = useState(null);
    const [chatNode, setChatNode]         = useState(null);
    const [chatMessages, setChatMessages] = useState([]);
    const [chatLoading, setChatLoading]   = useState(false);
    const [chatError, setChatError]       = useState(null);
    const [chatDraft, setChatDraft]       = useState('');
    const [chatSending, setChatSending]   = useState(false);

    async function loadChatThread(node) {
        setChatNode(node);
        setChatMessages([]);
        setChatLoading(true);
        setChatError(null);
        setChatDraft('');

        try {
            const res = await window.axios.get(route('messages.thread', node.friend_id));
            setChatMessages(res.data.messages ?? []);
        } catch (e) {
            console.error(e);
            setChatError('Unable to load messages right now.');
        } finally {
            setChatLoading(false);
        }
    }

    async function handleNodeClick(node) {
        setSelectedNode(node);
        setNodeData(null);
        setLoading(true);
        setError(null);

        try {
            const res  = await fetch(route('orbit.node', node.friend_id));
            if (!res.ok) {
                throw new Error(`Request failed with status ${res.status}`);
            }
            const data = await res.json();
            setNodeData(data);
        } catch (e) {
            console.error(e);
            setError('Unable to load this friend right now.');
        } finally {
            setLoading(false);
        }
    }

    function handleClose() {
        setSelectedNode(null);
        setNodeData(null);
        setLoading(false);
        setError(null);
    }

    function handleCloseChat() {
        setChatNode(null);
        setChatMessages([]);
        setChatLoading(false);
        setChatError(null);
        setChatDraft('');
        setChatSending(false);
    }

    function handleLogout() {
        router.post(route('logout'));
    }

    async function handleSendChat(event) {
        event.preventDefault();

        if (!chatNode || !chatDraft.trim() || chatSending) {
            return;
        }

        const content = chatDraft.trim();
        setChatSending(true);
        setChatError(null);

        try {
            const res = await window.axios.post(route('messages.send', chatNode.friend_id), {
                content,
            });

            if (res.data?.message) {
                setChatMessages((prev) => [...prev, res.data.message]);
            }

            setChatDraft('');
        } catch (e) {
            console.error(e);
            setChatError('Unable to send message right now.');
        } finally {
            setChatSending(false);
        }
    }

    return (
        <>
            <Head title="Orbit" />

            <div style={{
                minHeight: '100vh',
                background: 'radial-gradient(ellipse at center, #0f0a28 0%, #050510 100%)',
                position: 'relative',
                overflow: 'hidden',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
            }}>

                {/* Ambient background glow */}
                <div style={{
                    position: 'absolute',
                    width: '600px',
                    height: '600px',
                    borderRadius: '50%',
                    background: 'radial-gradient(circle, rgba(124,58,237,0.08) 0%, transparent 70%)',
                    top: '50%',
                    left: '50%',
                    transform: 'translate(-50%, -50%)',
                    pointerEvents: 'none',
                }} />

                {/* SVG Canvas */}
                <svg
                    viewBox="0 0 1000 800"
                    style={{ width: '100%', maxWidth: '900px', height: 'auto', display: 'block' }}
                >
                    {/* Orbital rings */}
                    {[1, 2, 3].map((level) => (
                        <circle
                            key={level}
                            cx={CENTER.x}
                            cy={CENTER.y}
                            r={RING_RADII[level]}
                            fill="none"
                            stroke="rgba(124,58,237,0.15)"
                            strokeWidth="1"
                            strokeDasharray="4 6"
                        />
                    ))}

                    {/* Friend nodes */}
                    {positionedOrbitNodes.map((node) => (
                        <FriendNode
                            key={node.friend_id}
                            node={node}
                            onClick={handleNodeClick}
                        />
                    ))}

                    {/* Center user node */}
                    <motion.circle
                        cx={CENTER.x}
                        cy={CENTER.y}
                        r={40}
                        fill="url(#centerGradient)"
                        animate={{ r: [38, 42, 38] }}
                        transition={{ duration: 4, repeat: Infinity, ease: 'easeInOut' }}
                    />
                    <defs>
                        <radialGradient id="centerGradient" cx="50%" cy="50%" r="50%">
                            <stop offset="0%" stopColor="#a78bfa" />
                            <stop offset="100%" stopColor="#7c3aed" />
                        </radialGradient>
                    </defs>
                    <text
                        x={CENTER.x}
                        y={CENTER.y + 58}
                        textAnchor="middle"
                        fill="#e2e8f0"
                        fontSize="13"
                        fontWeight="500"
                    >
                        {currentUser.display_name}
                    </text>
                </svg>

                {/* Friend panel */}
                <AnimatePresence>
                    {selectedNode && (
                <FriendPanel
                            node={selectedNode}
                            data={nodeData}
                            loading={loading}
                            error={error}
                            onClose={handleClose}
                            onOpenChat={loadChatThread}
                        />
                    )}
                </AnimatePresence>

                {/* Chat drawer */}
                <AnimatePresence>
                    {chatNode && (
                        <ChatDrawer
                            node={chatNode}
                            messages={chatMessages}
                            loading={chatLoading}
                            error={chatError}
                            draft={chatDraft}
                            sending={chatSending}
                            currentUserId={currentUser.id}
                            onDraftChange={setChatDraft}
                            onClose={handleCloseChat}
                            onSend={handleSendChat}
                        />
                    )}
                </AnimatePresence>

                {/* Friend sidebar */}
                <FriendSidebar
                    orbitNodes={positionedOrbitNodes}
                    activeNode={chatNode}
                    onSelect={loadChatThread}
                />

                {/* Top bar */}
                <div style={{
                    position: 'absolute',
                    top: '1.5rem',
                    left: '7rem',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '10px',
                }}>
                    <div style={{
                        width: '32px',
                        height: '32px',
                        borderRadius: '50%',
                        background: 'linear-gradient(135deg, #7c3aed, #4f46e5)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        fontSize: '16px',
                    }}>
                        🪐
                    </div>
                    <span style={{ color: 'white', fontWeight: '600', fontSize: '16px' }}>
                        Orbit
                    </span>
                </div>

                <button
                    type="button"
                    onClick={handleLogout}
                    style={{
                        position: 'absolute',
                        top: '1.5rem',
                        right: '1.5rem',
                        border: '1px solid rgba(255,255,255,0.1)',
                        borderRadius: '10px',
                        background: 'rgba(255,255,255,0.05)',
                        color: '#e2e8f0',
                        fontSize: '12px',
                        fontWeight: '700',
                        padding: '8px 12px',
                        cursor: 'pointer',
                        backdropFilter: 'blur(12px)',
                    }}
                >
                    Log Out
                </button>

                {/* Ring legend */}
                <div style={{
                    position: 'absolute',
                    bottom: '1.5rem',
                    left: '7rem',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '6px',
                }}>
                    {[
                        { level: 1, label: 'Close Friends',  color: '#7c3aed' },
                        { level: 2, label: 'Regular Contact', color: '#4f46e5' },
                        { level: 3, label: 'Acquaintances',  color: '#1e3a5f' },
                    ].map(({ level, label, color }) => (
                        <div key={level} style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                            <div style={{
                                width: '10px',
                                height: '10px',
                                borderRadius: '50%',
                                background: color,
                            }} />
                            <span style={{ color: '#64748b', fontSize: '11px' }}>{label}</span>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}
