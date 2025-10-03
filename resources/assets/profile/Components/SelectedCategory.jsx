const SelectedCategory = ({
  categoryName,
  divClassName,
  iconUrl,
  alt,
  name,
  buttonClassName,
  textTransform,
  handlerFunction,
  array,
  value = null,
}) => {
  return (
    <div className={`${divClassName} relative`}>
      <img className="absolute top-1/4 left-3" src={iconUrl} alt={alt} />
      <span
        className={`block min-w-[50px] mb-2 p-2 px-[31px] font-semibold text-[12px] leading-[22px] tracking-widest ${textTransform} text-white`}
        style={{
          backgroundColor: "rgba(255, 255, 255, 0.04)",
          border: "1px solid rgba(255, 255, 255, 0.1)",
        }}
      >
        {categoryName}
      </span>
      <input
        type="hidden"
        readOnly
        name={name}
        value={value ? value : categoryName}
      />
      <button
        className={`${buttonClassName} block absolute cursor-pointer bg-transparent right-3 top-[32%]`}
        type="button"
        style={{ border: "none" }}
        onClick={(e) => handlerFunction(e, divClassName, array, alt)}
      >
        <img src={`${assets_url}/images/cross-mini.svg`} alt="cross" />
      </button>
    </div>
  );
};

export default SelectedCategory;
