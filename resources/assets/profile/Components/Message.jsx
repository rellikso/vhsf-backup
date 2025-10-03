const Message = ({ style, text, top = '-100%' }) => {
  function messageColor() {
    switch (style) {
      case 'success':
        return '#2cbb00';
      case 'error':
        return '#D10D24';
    }
  }

  return (
    <p
      className="message w-auto px-4 py-3 rounded-lg leading-6 text-white text-center z-[1000] fixed left-2/4"
      style={{
        top: top,
        backgroundColor: messageColor(),
        transition: 'all .7s ease',
        transform: 'translateX(-50%)',
      }}
    >
      {text}
    </p>
  );
};

export default Message;
