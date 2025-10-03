import { useState, useEffect } from 'react';

const Tab = ({ id, text, number = '', handlerFunction, subscriptions }) => {
  return (
    <button
      className={`profile-tab${
        subscriptions ? ' profile-tab--subscriptions' : ''
      } block text-[14px] leading-6 font-semibold text-white uppercase tracking-widest py-2 px-3 border-0 border-b-2 border-transparent bg-transparent cursor-pointer`}
      id={id}
      onClick={(e) => handlerFunction(e.target.id)}
    >
      {text}
    </button>
  );
};

const Tabs = ({
  handlerFunction,
  activeTab,
  activePage,
  tabs,
  subscriptions,
}) => {
  const [tabId, setTabId] = useState(activeTab);

  function changeTab() {
    const tabs = document.querySelectorAll('.profile-tab');
    tabs.forEach((tab) => {
      tab.classList.remove('profile-tab--active');
    });
    tabs[tabId].classList.add('profile-tab--active');

    activePage(1);
  }

  useEffect(() => {
    changeTab();
    handlerFunction(tabId);
  }, [tabId]);

  return (
    <div
      className="profile-tabs flex justify-start items-center gap-x-8 max-w-[1344px] m-auto"
      style={{ borderBottom: '1px solid rgba(255, 255, 255, 0.1)' }}
    >
      {tabs.map((tub, i) => {
        return (
          <Tab
            id={i}
            text={tub}
            handlerFunction={setTabId}
            key={i}
            subscriptions={subscriptions}
          />
        );
      })}
    </div>
  );
};

export default Tabs;
