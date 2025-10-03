const CustomButton = ({ text, type = 'button', style = {}, classes = '' }) => {
  return (
    <button
      className={`button profile-custom-button block py-3 px-4 rounded-lg font-semibold text-[#080a1c] text-base cursor-pointer border-0 bg-[#5ef2e3] ${classes}`}
      type={type}
      style={{
        ...style,
        boxShadow:
          '0px 4px 8px rgba(0, 0, 0, 0.1), 0px 4px 24px rgba(94, 242, 227, 0.1)',
      }}
    >
      {text}
    </button>
  );
};

export default CustomButton;
