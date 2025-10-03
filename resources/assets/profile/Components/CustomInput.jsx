const CustomInput = ({
  type = 'text',
  name,
  value,
  autoComplete,
  required = true,
  handleChange,
  id,
  placeholder,
  minlength = 0,
  style = {},
}) => {
  return (
    <input
      className="customInput w-full h-12 px-4 rounded-lg mt-2 mb-6 text-white font-regular text-base outline-none"
      id={id}
      type={type}
      name={name}
      value={value}
      autoComplete={autoComplete}
      required={required}
      placeholder={placeholder}
      onChange={(e) => handleChange(e)}
      minLength={minlength}
      style={{
        backgroundColor: 'transparent',
        border: '1px solid #35363e',
        ...style,
      }}
    />
  );
};

export default CustomInput;
